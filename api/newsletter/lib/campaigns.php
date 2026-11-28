<?php
/** TAX TALK — Newsletter: campanhas, fila de envio e estatísticas. */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

function nl_camp_statuses()
{
    return [
        'draft'     => 'Rascunho',
        'scheduled' => 'Agendada',
        'sending'   => 'A enviar',
        'paused'    => 'Em pausa',
        'sent'      => 'Enviada',
    ];
}

function nl_camp_get($id)
{
    $st = nl_db()->prepare('SELECT * FROM nl_campaigns WHERE id = ?');
    $st->execute([(int) $id]);
    $row = $st->fetch();
    return $row ? $row : null;
}

function nl_camp_count()
{
    return (int) nl_db()->query('SELECT COUNT(*) FROM nl_campaigns')->fetchColumn();
}

/** Lista de campanhas com as contagens principais. */
function nl_camp_list($limit = 20, $offset = 0)
{
    $sql = 'SELECT c.*,
              (SELECT COUNT(*) FROM nl_deliveries d WHERE d.campaign_id = c.id AND d.status = \'sent\') AS sent_count,
              (SELECT COUNT(*) FROM nl_deliveries d WHERE d.campaign_id = c.id AND d.opened_at IS NOT NULL) AS opened_count,
              (SELECT COUNT(*) FROM nl_deliveries d WHERE d.campaign_id = c.id AND d.clicked_at IS NOT NULL) AS clicked_count
            FROM nl_campaigns c ORDER BY c.id DESC LIMIT ' . max(1, (int) $limit) . ' OFFSET ' . max(0, (int) $offset);
    return nl_db()->query($sql)->fetchAll();
}

/** Cria ou actualiza um rascunho. Devolve [id|null, erro]. */
function nl_camp_save($id, $subject, $preheader, $bodyHtml, $segment)
{
    $subject   = nl_one_line($subject, 150);
    $preheader = nl_one_line($preheader, 180);
    $segment   = nl_one_line($segment, 60);
    if (mb_strlen($subject, 'UTF-8') < 3) {
        return [null, 'Indique o assunto do e-mail (mínimo 3 caracteres).'];
    }
    if ($segment !== '' && !in_array($segment, nl_profiles(), true)) {
        $segment = '';
    }
    $body = nl_sanitize_html($bodyHtml);
    if (strlen($body) > 400000) {
        return [null, 'O conteúdo é demasiado grande.'];
    }

    $db  = nl_db();
    $now = nl_now();
    if ((int) $id > 0) {
        $cur = nl_camp_get($id);
        if ($cur === null) {
            return [null, 'Campanha não encontrada.'];
        }
        if (!in_array($cur['status'], ['draft', 'scheduled'], true)) {
            return [null, 'Só é possível editar campanhas em rascunho ou agendadas.'];
        }
        $db->prepare('UPDATE nl_campaigns SET subject = ?, preheader = ?, body_html = ?, segment_profile = ?, updated_at = ? WHERE id = ?')
            ->execute([$subject, $preheader, $body, $segment, $now, (int) $id]);
        return [(int) $id, ''];
    }
    $db->prepare('INSERT INTO nl_campaigns (subject, preheader, body_html, segment_profile, status, created_at, updated_at) VALUES (?, ?, ?, ?, \'draft\', ?, ?)')
        ->execute([$subject, $preheader, $body, $segment, $now, $now]);
    return [(int) $db->lastInsertId(), ''];
}

function nl_camp_delete($id)
{
    $cur = nl_camp_get($id);
    if ($cur === null) {
        return [false, 'Campanha não encontrada.'];
    }
    if ($cur['status'] === 'sending') {
        return [false, 'Pause o envio antes de eliminar a campanha.'];
    }
    nl_db()->prepare('DELETE FROM nl_campaigns WHERE id = ?')->execute([(int) $id]);
    return [true, ''];
}

function nl_camp_duplicate($id)
{
    $cur = nl_camp_get($id);
    if ($cur === null) {
        return null;
    }
    $now = nl_now();
    $db  = nl_db();
    $db->prepare('INSERT INTO nl_campaigns (subject, preheader, body_html, segment_profile, status, created_at, updated_at) VALUES (?, ?, ?, ?, \'draft\', ?, ?)')
        ->execute([mb_substr('Cópia de ' . $cur['subject'], 0, 150, 'UTF-8'), $cur['preheader'], $cur['body_html'], $cur['segment_profile'], $now, $now]);
    return (int) $db->lastInsertId();
}

/** Quantos subscritores activos receberiam a campanha. */
function nl_camp_recipients($segment)
{
    if ($segment !== '') {
        $st = nl_db()->prepare('SELECT COUNT(*) FROM nl_subscribers WHERE status = \'active\' AND profile = ?');
        $st->execute([(string) $segment]);
        return (int) $st->fetchColumn();
    }
    return (int) nl_db()->query('SELECT COUNT(*) FROM nl_subscribers WHERE status = \'active\'')->fetchColumn();
}

/** Corpo já limpo e estilizado (guardado em memória durante o pedido). */
function nl_camp_styled_body(array $camp)
{
    static $cache = [];
    $key = $camp['id'] . '|' . $camp['updated_at'];
    if (!isset($cache[$key])) {
        $cache[$key] = nl_style_html(nl_sanitize_html($camp['body_html']));
    }
    return $cache[$key];
}

/** Monta o e-mail final para um subscritor. */
function nl_camp_message(array $camp, array $sub, $deliveryId = 0, $subjectPrefix = '')
{
    $unsub = nl_unsubscribe_url($sub);
    $body  = nl_personalise(nl_camp_styled_body($camp), $sub);
    $subject = $subjectPrefix . nl_personalise_plain($camp['subject'], $sub);
    $html  = nl_email_html($subject, $camp['preheader'], $body, $unsub);
    if ((int) $deliveryId > 0 && nl_tracking_enabled()) {
        $html = nl_track_html($html, $deliveryId);
    }
    $headers = [
        'List-Unsubscribe'      => '<' . $unsub . '>',
        'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        'Precedence'            => 'bulk',
    ];
    return ['subject' => $subject, 'html' => $html, 'text' => nl_email_text($body, $unsub), 'headers' => $headers];
}

/** {{nome}} no assunto (texto simples, sem HTML). */
function nl_personalise_plain($text, array $sub)
{
    $first = nl_first_name(isset($sub['name']) ? $sub['name'] : '');
    return trim(strtr((string) $text, ['{{nome}}' => $first, '{{saudacao}}' => $first !== '' ? 'Olá ' . $first : 'Olá', '{{email}}' => isset($sub['email']) ? $sub['email'] : '']));
}

/** Envia uma mensagem de teste (não é contada nas estatísticas). Devolve [bool, erro]. */
function nl_camp_send_test(array $camp, $to, $name = '')
{
    if (!nl_valid_email($to)) {
        return [false, 'Indique um e-mail de teste válido.'];
    }
    $sub = ['id' => 0, 'email' => $to, 'name' => $name, 'token' => str_repeat('0', 40)];
    $msg = nl_camp_message($camp, $sub, 0, '[TESTE] ');
    $res = nl_send_mail($to, $name, $msg['subject'], $msg['html'], $msg['text'], $msg['headers']);
    nl_smtp_close();
    return $res;
}

// ---------- Estados e fila ----------

/** Coloca todos os destinatários na fila e passa a campanha a "a enviar". Devolve [bool, erro]. */
function nl_camp_queue($id)
{
    $camp = nl_camp_get($id);
    if ($camp === null) {
        return [false, 'Campanha não encontrada.'];
    }
    if (!in_array($camp['status'], ['draft', 'scheduled'], true)) {
        return [false, 'Esta campanha já foi enviada ou está em envio.'];
    }
    $hasText = trim(strip_tags($camp['body_html'])) !== '' || stripos($camp['body_html'], '<img') !== false;
    if (trim($camp['subject']) === '' || !$hasText) {
        return [false, 'Preencha o assunto e o conteúdo antes de enviar.'];
    }

    $db  = nl_db();
    $now = nl_now();
    $db->beginTransaction();
    try {
        $sql    = 'INSERT IGNORE INTO nl_deliveries (campaign_id, subscriber_id, status) SELECT ?, id, \'queued\' FROM nl_subscribers WHERE status = \'active\'';
        $params = [(int) $id];
        if ($camp['segment_profile'] !== '') {
            $sql     .= ' AND profile = ?';
            $params[] = $camp['segment_profile'];
        }
        $db->prepare($sql)->execute($params);

        $st = $db->prepare('SELECT COUNT(*) FROM nl_deliveries WHERE campaign_id = ?');
        $st->execute([(int) $id]);
        $total = (int) $st->fetchColumn();
        if ($total === 0) {
            $db->rollBack();
            return [false, 'Não há subscritores activos para este segmento.'];
        }
        $db->prepare('UPDATE nl_campaigns SET status = \'sending\', started_at = ?, finished_at = NULL, total = ?, updated_at = ? WHERE id = ?')
            ->execute([$now, $total, $now, (int) $id]);
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        nl_log('queue: ' . $e->getMessage());
        return [false, 'Não foi possível preparar o envio.'];
    }
    return [true, ''];
}

function nl_camp_schedule($id, $utc)
{
    $camp = nl_camp_get($id);
    if ($camp === null || !in_array($camp['status'], ['draft', 'scheduled'], true)) {
        return [false, 'Não é possível agendar esta campanha.'];
    }
    if ($utc === null || strtotime($utc . ' UTC') < time() + 60) {
        return [false, 'Escolha uma data e hora no futuro.'];
    }
    nl_db()->prepare('UPDATE nl_campaigns SET status = \'scheduled\', scheduled_at = ?, updated_at = ? WHERE id = ?')
        ->execute([$utc, nl_now(), (int) $id]);
    return [true, ''];
}

function nl_camp_unschedule($id)
{
    nl_db()->prepare('UPDATE nl_campaigns SET status = \'draft\', scheduled_at = NULL, updated_at = ? WHERE id = ? AND status = \'scheduled\'')
        ->execute([nl_now(), (int) $id]);
}

function nl_camp_pause($id)
{
    nl_db()->prepare('UPDATE nl_campaigns SET status = \'paused\', updated_at = ? WHERE id = ? AND status = \'sending\'')
        ->execute([nl_now(), (int) $id]);
}

function nl_camp_resume($id)
{
    nl_db()->prepare('UPDATE nl_campaigns SET status = \'sending\', updated_at = ? WHERE id = ? AND status = \'paused\'')
        ->execute([nl_now(), (int) $id]);
}

/** Volta a colocar na fila as mensagens que falharam. */
function nl_camp_requeue_failed($id)
{
    $db = nl_db();
    $st = $db->prepare('UPDATE nl_deliveries SET status = \'queued\', error = \'\', claimed_at = NULL WHERE campaign_id = ? AND status = \'failed\'');
    $st->execute([(int) $id]);
    $n = $st->rowCount();
    if ($n > 0) {
        $db->prepare('UPDATE nl_campaigns SET status = \'sending\', finished_at = NULL, updated_at = ? WHERE id = ? AND status = \'sent\'')
            ->execute([nl_now(), (int) $id]);
    }
    return $n;
}

/** Inicia as campanhas agendadas cuja hora já chegou. */
function nl_camp_start_due()
{
    $st = nl_db()->prepare('SELECT id FROM nl_campaigns WHERE status = \'scheduled\' AND scheduled_at IS NOT NULL AND scheduled_at <= ?');
    $st->execute([nl_now()]);
    foreach ($st->fetchAll() as $row) {
        nl_camp_queue((int) $row['id']);
    }
}

/** Marca como "enviada" as campanhas sem mensagens pendentes. */
function nl_camp_finish_done()
{
    $now = nl_now();
    nl_db()->prepare('UPDATE nl_campaigns SET status = \'sent\', finished_at = ?, updated_at = ?
                      WHERE status = \'sending\' AND NOT EXISTS (
                        SELECT 1 FROM nl_deliveries d WHERE d.campaign_id = nl_campaigns.id AND d.status IN (\'queued\', \'sending\'))')
        ->execute([$now, $now]);
}

/**
 * Envia até $max mensagens em fila (de todas as campanhas "a enviar"), respeitando o limite por hora.
 * Usado pelo painel (lotes curtos) e pelo cron (lotes maiores). Devolve contagens e se o limite foi atingido.
 */
function nl_process_queue($max = 20, $seconds = 20)
{
    $db       = nl_db();
    $max      = max(1, (int) $max);
    $deadline = microtime(true) + max(3, (int) $seconds);
    @set_time_limit((int) $seconds + 20);

    nl_camp_start_due();
    // recupera mensagens "reservadas" por um processo que foi interrompido (há mais de 10 minutos)
    $db->prepare('UPDATE nl_deliveries SET status = \'queued\', claimed_at = NULL WHERE status = \'sending\' AND claimed_at < ?')
        ->execute([gmdate('Y-m-d H:i:s', time() - 600)]);

    $result  = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'limited' => false];
    $perHour = nl_per_hour();
    $camps   = [];
    $done    = 0;

    while ($done < $max && microtime(true) < $deadline) {
        $chunk = min(10, $max - $done);
        if ($perHour > 0) {
            $st = $db->prepare('SELECT COUNT(*) FROM nl_deliveries WHERE status = \'sent\' AND sent_at >= ?');
            $st->execute([gmdate('Y-m-d H:i:s', time() - 3600)]);
            $room = $perHour - (int) $st->fetchColumn();
            if ($room <= 0) {
                $result['limited'] = true;
                break;
            }
            $chunk = min($chunk, $room);
        }
        $rows = $db->query('SELECT d.id, d.campaign_id, d.subscriber_id FROM nl_deliveries d
                            JOIN nl_campaigns c ON c.id = d.campaign_id
                            WHERE d.status = \'queued\' AND c.status = \'sending\'
                            ORDER BY d.id ASC LIMIT ' . (int) $chunk)->fetchAll();
        if (!$rows) {
            break;
        }
        foreach ($rows as $row) {
            $claim = $db->prepare('UPDATE nl_deliveries SET status = \'sending\', claimed_at = ? WHERE id = ? AND status = \'queued\'');
            $claim->execute([nl_now(), (int) $row['id']]);
            if ($claim->rowCount() !== 1) {
                continue;   // outro processo (cron / outro separador) já ficou com esta mensagem
            }
            $done++;

            $sub = nl_sub_by_id($row['subscriber_id']);
            if ($sub === null || $sub['status'] !== 'active') {
                $db->prepare('UPDATE nl_deliveries SET status = \'skipped\', error = ? WHERE id = ?')
                    ->execute(['Subscritor já não está activo.', (int) $row['id']]);
                $result['skipped']++;
                continue;
            }
            $cid = (int) $row['campaign_id'];
            if (!isset($camps[$cid])) {
                $camps[$cid] = nl_camp_get($cid);
            }
            $msg = nl_camp_message($camps[$cid], $sub, (int) $row['id']);
            $res = nl_send_mail($sub['email'], $sub['name'], $msg['subject'], $msg['html'], $msg['text'], $msg['headers']);

            if ($res[0]) {
                $db->prepare('UPDATE nl_deliveries SET status = \'sent\', sent_at = ?, error = \'\' WHERE id = ?')
                    ->execute([nl_now(), (int) $row['id']]);
                $result['sent']++;
            } else {
                $db->prepare('UPDATE nl_deliveries SET status = \'failed\', error = ? WHERE id = ?')
                    ->execute([mb_substr((string) $res[1], 0, 300, 'UTF-8'), (int) $row['id']]);
                $result['failed']++;
                nl_log('envio falhou (entrega ' . $row['id'] . '): ' . $res[1]);
            }
        }
    }

    nl_camp_finish_done();
    nl_smtp_close();
    return $result;
}

// ---------- Estatísticas ----------

function nl_camp_stats($id)
{
    $st = nl_db()->prepare('SELECT COUNT(*) AS total,
            SUM(status = \'sent\') AS sent,
            SUM(status = \'failed\') AS failed,
            SUM(status IN (\'queued\', \'sending\')) AS pending,
            SUM(status = \'skipped\') AS skipped,
            SUM(opened_at IS NOT NULL) AS opened,
            SUM(clicked_at IS NOT NULL) AS clicked
          FROM nl_deliveries WHERE campaign_id = ?');
    $st->execute([(int) $id]);
    $r = $st->fetch();
    $out = [];
    foreach (['total', 'sent', 'failed', 'pending', 'skipped', 'opened', 'clicked'] as $k) {
        $out[$k] = isset($r[$k]) ? (int) $r[$k] : 0;
    }
    $c = nl_db()->prepare('SELECT COUNT(*) FROM nl_clicks WHERE campaign_id = ?');
    $c->execute([(int) $id]);
    $out['clicks_total'] = (int) $c->fetchColumn();
    $out['open_rate']    = $out['sent'] > 0 ? round($out['opened'] * 100 / $out['sent'], 1) : 0;
    $out['click_rate']   = $out['sent'] > 0 ? round($out['clicked'] * 100 / $out['sent'], 1) : 0;
    return $out;
}

function nl_camp_top_links($id, $limit = 8)
{
    $st = nl_db()->prepare('SELECT url, COUNT(*) AS clicks, COUNT(DISTINCT delivery_id) AS people
                            FROM nl_clicks WHERE campaign_id = ? GROUP BY url ORDER BY clicks DESC LIMIT ' . max(1, (int) $limit));
    $st->execute([(int) $id]);
    return $st->fetchAll();
}

/** Mensagens de uma campanha (com filtro por estado). Devolve [linhas, total]. */
function nl_camp_deliveries($id, $status, $page, $per)
{
    $db     = nl_db();
    $where  = 'WHERE d.campaign_id = ?';
    $params = [(int) $id];
    if (in_array($status, ['queued', 'sending', 'sent', 'failed', 'skipped'], true)) {
        $where   .= ' AND d.status = ?';
        $params[] = $status;
    }
    $st = $db->prepare('SELECT COUNT(*) FROM nl_deliveries d ' . $where);
    $st->execute($params);
    $total  = (int) $st->fetchColumn();
    $per    = max(1, (int) $per);
    $offset = max(0, ((int) $page - 1) * $per);
    $st = $db->prepare('SELECT d.*, s.email, s.name FROM nl_deliveries d JOIN nl_subscribers s ON s.id = d.subscriber_id '
        . $where . ' ORDER BY d.id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
    $st->execute($params);
    return [$st->fetchAll(), $total];
}

/** Resumo para o painel inicial. */
function nl_sent_last_hour()
{
    $st = nl_db()->prepare('SELECT COUNT(*) FROM nl_deliveries WHERE status = \'sent\' AND sent_at >= ?');
    $st->execute([gmdate('Y-m-d H:i:s', time() - 3600)]);
    return (int) $st->fetchColumn();
}
