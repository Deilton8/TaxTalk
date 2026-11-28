<?php
/** TAX TALK — Newsletter: subscritores (subscrição com dupla confirmação, cancelamento, importação/exportação). */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

function nl_sub_statuses()
{
    return [
        'pending'      => 'Por confirmar',
        'active'       => 'Activo',
        'unsubscribed' => 'Cancelado',
        'bounced'      => 'Devolvido',
    ];
}

function nl_sub_by_email($email)
{
    $st = nl_db()->prepare('SELECT * FROM nl_subscribers WHERE email = ?');
    $st->execute([(string) $email]);
    $row = $st->fetch();
    return $row ? $row : null;
}

function nl_sub_by_token($token)
{
    $st = nl_db()->prepare('SELECT * FROM nl_subscribers WHERE token = ?');
    $st->execute([(string) $token]);
    $row = $st->fetch();
    return $row ? $row : null;
}

function nl_sub_by_id($id)
{
    $st = nl_db()->prepare('SELECT * FROM nl_subscribers WHERE id = ?');
    $st->execute([(int) $id]);
    $row = $st->fetch();
    return $row ? $row : null;
}

function nl_unsubscribe_url(array $sub)
{
    return nl_url('api/newsletter/unsubscribe.php') . '?t=' . $sub['token'];
}

/** Envia o e-mail de confirmação (dupla confirmação). Devolve [bool, erro]. */
function nl_send_confirmation(array $sub)
{
    $url  = nl_url('api/newsletter/confirm.php') . '?t=' . $sub['token'];
    $name = nl_first_name($sub['name']);

    $inner = '<p style="margin:0 0 18px;font-size:16px;line-height:1.7;color:#334155;">' . ($name !== '' ? 'Olá ' . h($name) . ',' : 'Olá,') . '</p>'
        . '<h2 style="margin:0 0 14px;font-family:Georgia,\'Times New Roman\',serif;font-size:24px;line-height:1.25;color:#0b1b2b;">Confirme a sua subscrição</h2>'
        . '<p style="margin:0 0 18px;font-size:16px;line-height:1.7;color:#334155;">Recebemos um pedido para subscrever a newsletter do <strong>TAX TALK</strong> com este endereço de e-mail. '
        . 'Para activar a subscrição, confirme clicando no botão abaixo.</p>'
        . nl_button_html($url, 'Confirmar subscrição')
        . '<p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#64748b;">Se o botão não funcionar, copie e cole esta ligação no navegador:<br>'
        . '<a href="' . h($url) . '" style="color:#8a5e1f;word-break:break-all;">' . h($url) . '</a></p>';

    $subject = 'Confirme a sua subscrição da newsletter TAX TALK';
    $html    = nl_email_html($subject, 'Falta só um passo para receber as novidades do TAX TALK.', $inner, '');
    $text    = "Confirme a sua subscrição\n\nPara activar a subscrição da newsletter do TAX TALK, abra esta ligação:\n"
        . $url . "\n\nSe não foi você a pedi-la, ignore esta mensagem.\n";

    $res = nl_send_mail($sub['email'], $sub['name'], $subject, $html, $text);
    if ($res[0]) {
        nl_db()->prepare('UPDATE nl_subscribers SET confirm_sent_at = ? WHERE id = ?')->execute([nl_now(), (int) $sub['id']]);
    }
    return $res;
}

/**
 * Pedido de subscrição vindo do site.
 * Devolve ['state' => 'sent'|'already'|'recent'|'mail_error', 'error' => '...'].
 * O visitante vê sempre a mesma mensagem (não revelamos se o e-mail já existe).
 */
function nl_subscribe($email, $name, $profile, $source = 'website')
{
    $db  = nl_db();
    $now = nl_now();
    $sub = nl_sub_by_email($email);

    if ($sub === null) {
        $db->prepare('INSERT INTO nl_subscribers (email, name, profile, status, token, source, ip_hash, consent_at, created_at, updated_at)
                      VALUES (?, ?, ?, \'pending\', ?, ?, ?, ?, ?, ?)')
            ->execute([$email, $name, $profile, nl_token(20), $source, nl_ip_hash(), $now, $now, $now]);
        $sub = nl_sub_by_email($email);
    } elseif ($sub['status'] === 'active') {
        return ['state' => 'already', 'error' => ''];
    } else {
        if ($sub['status'] === 'pending' && !empty($sub['confirm_sent_at'])
            && strtotime($sub['confirm_sent_at'] . ' UTC') > time() - 600) {
            return ['state' => 'recent', 'error' => ''];   // já enviámos há menos de 10 minutos
        }
        $db->prepare('UPDATE nl_subscribers SET status = \'pending\', name = ?, profile = ?, source = ?, ip_hash = ?, consent_at = ?, updated_at = ? WHERE id = ?')
            ->execute([$name !== '' ? $name : $sub['name'], $profile !== '' ? $profile : $sub['profile'], $source, nl_ip_hash(), $now, $now, (int) $sub['id']]);
        $sub = nl_sub_by_email($email);
    }

    $res = nl_send_confirmation($sub);
    return ['state' => $res[0] ? 'sent' : 'mail_error', 'error' => $res[1]];
}

/** Confirma a subscrição. Devolve 'ok' | 'already' | 'invalid'. */
function nl_confirm($token)
{
    $sub = nl_sub_by_token($token);
    if ($sub === null) {
        return 'invalid';
    }
    if ($sub['status'] === 'active') {
        return 'already';
    }
    if ($sub['status'] !== 'pending') {
        return 'invalid';   // cancelado ou devolvido: tem de voltar a subscrever pelo site
    }
    $now = nl_now();
    nl_db()->prepare('UPDATE nl_subscribers SET status = \'active\', confirmed_at = ?, unsubscribed_at = NULL, updated_at = ? WHERE id = ?')
        ->execute([$now, $now, (int) $sub['id']]);
    return 'ok';
}

/** Cancela a subscrição pelo token da ligação do e-mail. Devolve o subscritor ou null. */
function nl_unsubscribe($token)
{
    $sub = nl_sub_by_token($token);
    if ($sub === null) {
        return null;
    }
    if ($sub['status'] !== 'unsubscribed') {
        $now = nl_now();
        nl_db()->prepare('UPDATE nl_subscribers SET status = \'unsubscribed\', unsubscribed_at = ?, updated_at = ? WHERE id = ?')
            ->execute([$now, $now, (int) $sub['id']]);
    }
    return $sub;
}

/** e-mail parcialmente escondido: m****@exemplo.com */
function nl_mask_email($email)
{
    $parts = explode('@', (string) $email, 2);
    if (count($parts) !== 2) {
        return '';
    }
    $local = $parts[0];
    return mb_substr($local, 0, 1, 'UTF-8') . str_repeat('*', max(2, min(6, mb_strlen($local, 'UTF-8') - 1))) . '@' . $parts[1];
}

// ---------- Listagem e estatísticas (painel) ----------

/** Constrói o WHERE a partir dos filtros. Devolve [sql, params]. */
function nl_sub_where(array $f)
{
    $where  = [];
    $params = [];
    $labels = nl_sub_statuses();
    if (!empty($f['status']) && isset($labels[$f['status']])) {
        $where[]  = 'status = ?';
        $params[] = $f['status'];
    }
    if (isset($f['profile']) && $f['profile'] !== '') {
        $where[]  = 'profile = ?';
        $params[] = $f['profile'];
    }
    if (!empty($f['q'])) {
        $where[]  = '(email LIKE ? OR name LIKE ?)';
        $like     = '%' . str_replace(['%', '_'], ['', ''], (string) $f['q']) . '%';
        $params[] = $like;
        $params[] = $like;
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

/** Devolve [linhas, total]. */
function nl_sub_list(array $f, $page, $per)
{
    $db = nl_db();
    list($w, $p) = nl_sub_where($f);
    $st = $db->prepare('SELECT COUNT(*) FROM nl_subscribers' . $w);
    $st->execute($p);
    $total = (int) $st->fetchColumn();

    $per    = max(1, (int) $per);
    $offset = max(0, ((int) $page - 1) * $per);
    $st = $db->prepare('SELECT * FROM nl_subscribers' . $w . ' ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
    $st->execute($p);
    return [$st->fetchAll(), $total];
}

function nl_sub_counts()
{
    $out = ['pending' => 0, 'active' => 0, 'unsubscribed' => 0, 'bounced' => 0, 'all' => 0];
    foreach (nl_db()->query('SELECT status, COUNT(*) AS c FROM nl_subscribers GROUP BY status') as $r) {
        if (isset($out[$r['status']])) {
            $out[$r['status']] = (int) $r['c'];
        }
        $out['all'] += (int) $r['c'];
    }
    return $out;
}

/** Novas subscrições confirmadas por dia nos últimos $days dias (inclui dias a zero). */
function nl_sub_growth($days = 30)
{
    $days  = max(1, (int) $days);
    $since = gmdate('Y-m-d', time() - ($days - 1) * 86400);
    $st    = nl_db()->prepare('SELECT substr(confirmed_at, 1, 10) AS d, COUNT(*) AS c FROM nl_subscribers WHERE confirmed_at >= ? GROUP BY d');
    $st->execute([$since]);
    $map = [];
    foreach ($st->fetchAll() as $r) {
        $map[$r['d']] = (int) $r['c'];
    }
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = gmdate('Y-m-d', time() - $i * 86400);
        $out[] = ['date' => $d, 'count' => isset($map[$d]) ? $map[$d] : 0];
    }
    return $out;
}

/** Cria ou actualiza um subscritor a partir do painel. Devolve [id|null, erro]. */
function nl_sub_save($id, $email, $name, $profile, $status)
{
    $email = nl_one_line($email, 160);
    if (!nl_valid_email($email)) {
        return [null, 'Indique um endereço de e-mail válido.'];
    }
    $labels = nl_sub_statuses();
    if (!isset($labels[$status])) {
        $status = 'active';
    }
    $name    = nl_one_line($name, 120);
    $profile = nl_one_line($profile, 60);
    $db      = nl_db();
    $now     = nl_now();

    $other = nl_sub_by_email($email);
    if ($other !== null && (int) $other['id'] !== (int) $id) {
        return [null, 'Já existe um subscritor com este e-mail.'];
    }

    if ((int) $id > 0) {
        $cur = nl_sub_by_id($id);
        if ($cur === null) {
            return [null, 'Subscritor não encontrado.'];
        }
        $confirmed = $cur['confirmed_at'];
        $unsub     = $cur['unsubscribed_at'];
        if ($status === 'active' && $cur['status'] !== 'active') {
            $confirmed = $confirmed ? $confirmed : $now;
            $unsub     = null;
        }
        if ($status === 'unsubscribed' && $cur['status'] !== 'unsubscribed') {
            $unsub = $now;
        }
        $db->prepare('UPDATE nl_subscribers SET email = ?, name = ?, profile = ?, status = ?, confirmed_at = ?, unsubscribed_at = ?, updated_at = ? WHERE id = ?')
            ->execute([$email, $name, $profile, $status, $confirmed, $unsub, $now, (int) $id]);
        return [(int) $id, ''];
    }

    $db->prepare('INSERT INTO nl_subscribers (email, name, profile, status, token, source, ip_hash, consent_at, confirmed_at, unsubscribed_at, created_at, updated_at)
                  VALUES (?, ?, ?, ?, ?, \'painel\', \'\', ?, ?, ?, ?, ?)')
        ->execute([$email, $name, $profile, $status, nl_token(20), $now,
            $status === 'active' ? $now : null, $status === 'unsubscribed' ? $now : null, $now, $now]);
    return [(int) $db->lastInsertId(), ''];
}

function nl_sub_delete($id)
{
    nl_db()->prepare('DELETE FROM nl_subscribers WHERE id = ?')->execute([(int) $id]);
}

/** Aplica um estado a vários subscritores de uma vez. */
function nl_sub_bulk_status(array $ids, $status)
{
    $labels = nl_sub_statuses();
    if (!$ids || !isset($labels[$status])) {
        return 0;
    }
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return 0;
    }
    $now = nl_now();
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $extra = '';
    if ($status === 'active') {
        $extra = ', confirmed_at = COALESCE(confirmed_at, \'' . $now . '\'), unsubscribed_at = NULL';
    } elseif ($status === 'unsubscribed') {
        $extra = ', unsubscribed_at = \'' . $now . '\'';
    }
    $st = nl_db()->prepare('UPDATE nl_subscribers SET status = ?, updated_at = ?' . $extra . ' WHERE id IN (' . $in . ')');
    $st->execute(array_merge([$status, $now], $ids));
    return $st->rowCount();
}

function nl_sub_bulk_delete(array $ids)
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return 0;
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = nl_db()->prepare('DELETE FROM nl_subscribers WHERE id IN (' . $in . ')');
    $st->execute($ids);
    return $st->rowCount();
}

// ---------- Importação e exportação CSV ----------

/**
 * Importa um ficheiro CSV (colunas: email, nome, perfil; com ou sem linha de cabeçalho; separador , ou ;).
 * Só acrescenta endereços novos: nunca reactiva quem já cancelou a subscrição.
 * Devolve ['added' => n, 'skipped' => n, 'invalid' => n, 'error' => ''].
 */
function nl_sub_import($path)
{
    $res = ['added' => 0, 'skipped' => 0, 'invalid' => 0, 'error' => ''];
    $fh  = @fopen($path, 'r');
    if (!$fh) {
        $res['error'] = 'Não foi possível ler o ficheiro.';
        return $res;
    }
    $firstLine = (string) fgets($fh);
    rewind($fh);
    $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
    $delim = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

    // saltar o BOM UTF-8, se existir
    if (fread($fh, 3) !== "\xEF\xBB\xBF") {
        rewind($fh);
    }

    $cols = ['email' => 0, 'name' => 1, 'profile' => 2];
    $db   = nl_db();
    $now  = nl_now();
    $ins  = $db->prepare('INSERT IGNORE INTO nl_subscribers (email, name, profile, status, token, source, ip_hash, consent_at, confirmed_at, created_at, updated_at)
                          VALUES (?, ?, ?, \'active\', ?, \'importação\', \'\', ?, ?, ?, ?)');
    $seen = [];
    $n    = 0;
    $db->beginTransaction();
    try {
        while (($row = fgetcsv($fh, 4000, $delim, '"', '\\')) !== false) {
            $n++;
            if ($n > 5000) {
                break;
            }
            if (!is_array($row) || (count($row) === 1 && trim((string) $row[0]) === '')) {
                continue;
            }
            if ($n === 1) {
                $hasEmail = false;
                foreach ($row as $cell) {
                    if (strpos((string) $cell, '@') !== false) {
                        $hasEmail = true;
                    }
                }
                if (!$hasEmail) {   // primeira linha = cabeçalho: descobrir as colunas pelo nome
                    foreach ($row as $i => $cell) {
                        $c = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell)));
                        if (in_array($c, ['email', 'e-mail', 'mail'], true)) {
                            $cols['email'] = $i;
                        } elseif (in_array($c, ['nome', 'name'], true)) {
                            $cols['name'] = $i;
                        } elseif (in_array($c, ['perfil', 'profile'], true)) {
                            $cols['profile'] = $i;
                        }
                    }
                    continue;
                }
            }
            $email = strtolower(nl_one_line(isset($row[$cols['email']]) ? $row[$cols['email']] : '', 160));
            if (!nl_valid_email($email)) {
                $res['invalid']++;
                continue;
            }
            if (isset($seen[$email])) {
                $res['skipped']++;
                continue;
            }
            $seen[$email] = true;
            $name    = nl_one_line(isset($row[$cols['name']]) ? $row[$cols['name']] : '', 120);
            $profile = nl_one_line(isset($row[$cols['profile']]) ? $row[$cols['profile']] : '', 60);
            $ins->execute([$email, $name, $profile, nl_token(20), $now, $now, $now, $now]);
            if ($ins->rowCount() > 0) {
                $res['added']++;
            } else {
                $res['skipped']++;
            }
        }
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        $res['error'] = 'Erro durante a importação: nada foi guardado.';
        nl_log('import: ' . $e->getMessage());
    }
    fclose($fh);
    return $res;
}

/** Protege contra "injecção de fórmulas" quando o CSV é aberto no Excel. */
function nl_csv_cell($v)
{
    $v = (string) $v;
    if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) {
        return "'" . $v;
    }
    return $v;
}

/** Envia o CSV dos subscritores (com os filtros indicados) directamente para o navegador. */
function nl_sub_export(array $f)
{
    list($w, $p) = nl_sub_where($f);
    $st = nl_db()->prepare('SELECT email, name, profile, status, source, consent_at, confirmed_at, unsubscribed_at, created_at FROM nl_subscribers' . $w . ' ORDER BY id ASC');
    $st->execute($p);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscritores-taxtalk-' . gmdate('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['email', 'nome', 'perfil', 'estado', 'origem', 'consentimento_em', 'confirmado_em', 'cancelado_em', 'criado_em'], ';', '"', '\\');
    $labels = nl_sub_statuses();
    while ($r = $st->fetch()) {
        fputcsv($out, [
            nl_csv_cell($r['email']), nl_csv_cell($r['name']), nl_csv_cell($r['profile']),
            isset($labels[$r['status']]) ? $labels[$r['status']] : $r['status'], nl_csv_cell($r['source']),
            $r['consent_at'], $r['confirmed_at'], $r['unsubscribed_at'], $r['created_at'],
        ], ';', '"', '\\');
    }
    fclose($out);
    exit;
}
