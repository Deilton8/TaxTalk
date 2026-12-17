<?php
/**
 * TAX TALK — servidor MCP público e SÓ DE LEITURA (Model Context Protocol, transporte HTTP "streamable").
 * Endereço público: https://taxtalkmz.com/mcp  (reencaminhado por .htaccess para este ficheiro).
 *
 * Ferramentas: get_organization_info, list_pages, get_page, search_site.
 * Recursos: cada página do website em Markdown (taxtalk://page/<slug>).
 * Os dados vêm de api/mcp/site.json e markdown/*.markdown, gerados por tools/build-agent-files.py.
 * Sem sessões, sem base de dados, sem escrita. Compatível com PHP 7.2+.
 */

const MCP_LATEST   = '2025-06-18';
const MCP_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, MCP-Protocol-Version, Mcp-Session-Id');
header('Access-Control-Max-Age: 86400');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($method !== 'POST') {
    // este servidor não oferece fluxo SSE: GET não é suportado (conforme a especificação)
    http_response_code(405);
    header('Allow: POST, OPTIONS');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Use POST com um pedido JSON-RPC 2.0. Descrição: /.well-known/mcp/server-card.json'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- dados ----------
$ROOT = dirname(__DIR__);

function mcp_site()
{
    static $d = null;
    if ($d === null) {
        $raw = @file_get_contents(__DIR__ . '/mcp/site.json');
        $d = $raw ? json_decode($raw, true) : null;
        if (!is_array($d)) {
            $d = ['organization' => [], 'pages' => []];
        }
    }
    return $d;
}

function mcp_page_markdown($slug)
{
    if (!preg_match('/^[a-z0-9\-]{1,60}$/', (string) $slug)) {
        return null;
    }
    $file = dirname(__DIR__) . '/markdown/' . $slug . '.markdown';
    return is_file($file) ? (string) file_get_contents($file) : null;
}

function mcp_text($t, $isError = false)
{
    return ['content' => [['type' => 'text', 'text' => is_string($t) ? $t : json_encode($t, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]], 'isError' => (bool) $isError];
}

function mcp_tools()
{
    $slugs = [];
    foreach (mcp_site()['pages'] as $p) {
        $slugs[] = $p['slug'];
    }
    $none = ['type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false];
    $ro   = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
    return [
        ['name' => 'get_organization_info', 'title' => 'Informação da organização',
            'description' => 'Devolve os dados do TAX TALK: descrição, áreas temáticas, fundadora, localização e contactos.',
            'inputSchema' => $none, 'annotations' => $ro],
        ['name' => 'list_pages', 'title' => 'Listar páginas',
            'description' => 'Lista as páginas do website (título, descrição, endereço HTML e endereço Markdown).',
            'inputSchema' => $none, 'annotations' => $ro],
        ['name' => 'get_page', 'title' => 'Ler uma página',
            'description' => 'Devolve o texto (Markdown) de uma página do website.',
            'inputSchema' => ['type' => 'object', 'properties' => ['page' => ['type' => 'string', 'enum' => $slugs, 'description' => 'Identificador da página.']],
                'required' => ['page'], 'additionalProperties' => false],
            'annotations' => $ro],
        ['name' => 'search_site', 'title' => 'Pesquisar no website',
            'description' => 'Pesquisa palavras no conteúdo das páginas e devolve excertos com a ligação.',
            'inputSchema' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 120, 'description' => 'Texto a pesquisar.']],
                'required' => ['query'], 'additionalProperties' => false],
            'annotations' => $ro],
    ];
}

/** Pesquisa simples: pontua cada página pelo número de palavras encontradas e devolve excertos. */
function mcp_search($query)
{
    $query = trim(preg_replace('/\s+/u', ' ', (string) $query));
    $words = array_values(array_filter(explode(' ', mb_strtolower($query, 'UTF-8')), function ($w) {
        return mb_strlen($w, 'UTF-8') >= 2;
    }));
    if (!$words) {
        return [];
    }
    $results = [];
    foreach (mcp_site()['pages'] as $p) {
        $md = mcp_page_markdown($p['slug']);
        if ($md === null) {
            continue;
        }
        $low   = mb_strtolower($md, 'UTF-8');
        $score = 0;
        $first = null;
        foreach ($words as $w) {
            $c = mb_substr_count($low, $w, 'UTF-8');
            $score += $c;
            if ($c > 0 && $first === null) {
                $first = mb_strpos($low, $w, 0, 'UTF-8');
            }
        }
        if ($score > 0) {
            $start   = max(0, (int) $first - 120);
            $excerpt = trim(preg_replace('/\s+/u', ' ', mb_substr($md, $start, 320, 'UTF-8')));
            $results[] = ['score' => $score, 'page' => $p['slug'], 'title' => $p['title'], 'url' => $p['url'], 'excerpt' => ($start > 0 ? '… ' : '') . $excerpt . ' …'];
        }
    }
    usort($results, function ($a, $b) {
        return $b['score'] - $a['score'];
    });
    return array_slice($results, 0, 6);
}

function mcp_call_tool($name, $args)
{
    $site = mcp_site();
    switch ($name) {
        case 'get_organization_info':
            return mcp_text($site['organization']);
        case 'list_pages':
            return mcp_text($site['pages']);
        case 'get_page':
            $slug = isset($args['page']) ? (string) $args['page'] : '';
            $md   = mcp_page_markdown($slug);
            return $md === null ? mcp_text('Página desconhecida. Use list_pages.', true) : mcp_text($md);
        case 'search_site':
            $q = isset($args['query']) ? (string) $args['query'] : '';
            if (mb_strlen(trim($q), 'UTF-8') < 2 || mb_strlen($q, 'UTF-8') > 120) {
                return mcp_text('A pesquisa deve ter entre 2 e 120 caracteres.', true);
            }
            $r = mcp_search($q);
            return $r ? mcp_text($r) : mcp_text('Sem resultados para «' . $q . '».');
    }
    return null;
}

// ---------- JSON-RPC ----------
function rpc_error($id, $code, $message)
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
}

/** Trata um pedido; devolve a resposta (array) ou null quando é uma notificação. */
function mcp_handle($req)
{
    if (!is_array($req) || !isset($req['jsonrpc']) || $req['jsonrpc'] !== '2.0' || !isset($req['method']) || !is_string($req['method'])) {
        return rpc_error(isset($req['id']) ? $req['id'] : null, -32600, 'Pedido inválido.');
    }
    $isNotification = !array_key_exists('id', $req);
    $id     = $isNotification ? null : $req['id'];
    $method = $req['method'];
    $params = isset($req['params']) && is_array($req['params']) ? $req['params'] : [];

    if ($isNotification) {
        return null;   // ex.: notifications/initialized
    }

    switch ($method) {
        case 'initialize':
            $want = isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : '';
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => [
                'protocolVersion' => in_array($want, MCP_VERSIONS, true) ? $want : MCP_LATEST,
                'capabilities'    => ['tools' => ['listChanged' => false], 'resources' => ['subscribe' => false, 'listChanged' => false]],
                'serverInfo'      => ['name' => 'taxtalkmz-site', 'title' => 'TAX TALK', 'version' => '1.0.0'],
                'instructions'    => 'Servidor só de leitura do website TAX TALK. Comece por get_organization_info ou list_pages; use get_page para ler uma página e search_site para pesquisar.',
            ]];
        case 'ping':
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => new stdClass()];
        case 'tools/list':
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => ['tools' => mcp_tools()]];
        case 'tools/call':
            $name = isset($params['name']) ? (string) $params['name'] : '';
            $args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : [];
            $res  = mcp_call_tool($name, $args);
            if ($res === null) {
                return rpc_error($id, -32602, 'Ferramenta desconhecida: ' . $name);
            }
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $res];
        case 'resources/list':
            $items = [];
            foreach (mcp_site()['pages'] as $p) {
                $items[] = ['uri' => 'taxtalk://page/' . $p['slug'], 'name' => $p['slug'], 'title' => $p['title'], 'description' => $p['description'], 'mimeType' => 'text/markdown'];
            }
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => ['resources' => $items]];
        case 'resources/read':
            $uri = isset($params['uri']) ? (string) $params['uri'] : '';
            if (preg_match('#^taxtalk://page/([a-z0-9\-]+)$#', $uri, $m) && ($md = mcp_page_markdown($m[1])) !== null) {
                return ['jsonrpc' => '2.0', 'id' => $id, 'result' => ['contents' => [['uri' => $uri, 'mimeType' => 'text/markdown', 'text' => $md]]]];
            }
            return rpc_error($id, -32002, 'Recurso não encontrado.');
        default:
            return rpc_error($id, -32601, 'Método não suportado: ' . $method);
    }
}

try {
    $raw = (string) file_get_contents('php://input', false, null, 0, 65536);
    $in  = json_decode($raw, true);
    if ($in === null && trim($raw) !== 'null') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode(rpc_error(null, -32700, 'JSON inválido.'), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $isBatch = is_array($in) && array_keys($in) === range(0, count($in) - 1) && count($in) > 0;
    if ($isBatch) {
        $out = [];
        foreach (array_slice($in, 0, 20) as $r) {
            $x = mcp_handle($r);
            if ($x !== null) {
                $out[] = $x;
            }
        }
        if (!$out) {
            http_response_code(202);
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $x = mcp_handle($in);
    if ($x === null) {
        http_response_code(202);   // notificação aceite
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($x, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(rpc_error(null, -32603, 'Erro interno.'), JSON_UNESCAPED_UNICODE);
}
