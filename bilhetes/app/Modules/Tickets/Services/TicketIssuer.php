<?php
namespace App\Modules\Tickets\Services;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Log;
use App\Core\Mailer;
use App\Modules\Checkout\Models\Order;
use App\Modules\Tickets\Models\Ticket;

class TicketIssuer
{
    /**
     * Confirma o pagamento do pedido e emite os bilhetes (uma só vez, mesmo que seja chamado repetidamente).
     * $via: mpesa | manual | free. Devolve true se foi esta chamada que confirmou o pedido.
     */
    public static function settle($orderId, $via, $paymentId = null)
    {
        $now = utc_now();
        Db::begin();
        try {
            $n = Db::exec('UPDATE bl_orders SET status = \'paid\', paid_at = ?, paid_via = ?, updated_at = ?
                           WHERE id = ? AND status IN (\'pending\', \'review\', \'expired\')', [$now, (string) $via, $now, (int) $orderId]);
            if ($n !== 1) {
                Db::rollback();
                return false;
            }
            $order = Order::find($orderId);
            foreach (Order::items($orderId) as $it) {
                for ($i = 0; $i < (int) $it['qty']; $i++) {
                    Ticket::create($orderId, (int) $order['event_id'], (int) $it['ticket_type_id']);
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            Log::write('settle falhou (pedido ' . $orderId . '): ' . $e->getMessage());
            throw $e;
        }
        Audit::log('order_paid', 'order', (int) $orderId, 'via ' . $via . ($paymentId ? ' · pagamento ' . $paymentId : ''));
        self::sendEmail((int) $orderId);
        return true;
    }

    /** Anula os bilhetes e cancela o pedido (liberta a lotação). */
    public static function cancel($orderId)
    {
        $now = utc_now();
        Db::begin();
        try {
            Db::exec('UPDATE bl_orders SET status = \'cancelled\', updated_at = ? WHERE id = ? AND status <> \'cancelled\'', [$now, (int) $orderId]);
            Db::exec('UPDATE bl_tickets SET status = \'void\' WHERE order_id = ? AND status <> \'used\'', [(int) $orderId]);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /** Envia (ou reenvia) o e-mail com as ligações dos bilhetes. Devolve [bool, erro]. */
    public static function sendEmail($orderId)
    {
        $order = Order::find($orderId);
        if (!$order || $order['status'] !== 'paid') {
            return [false, 'O pedido não está pago.'];
        }
        $tickets = Ticket::forOrder($orderId);
        $orderUrl = abs_url('/pedido/' . $order['ref'] . '/' . $order['token']);
        $first = mb_substr(trim((string) preg_split('/\s+/', trim($order['buyer_name']))[0]), 0, 40, 'UTF-8');

        $rows = '';
        $text = "Olá " . $first . ",\n\nO seu pagamento foi confirmado. Bilhetes para: " . $order['event_title'] . "\n"
              . pt_date_long($order['event_starts']) . "\n" . trim($order['event_venue'] . ', ' . $order['event_city'], ', ') . "\n\n";
        foreach ($tickets as $t) {
            $link = abs_url('/bilhete/' . $t['code']);
            $rows .= '<tr><td style="padding:12px 0;border-bottom:1px solid #e2e8f0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#334155;">'
                . '<strong style="color:#0b1b2b;">' . e($t['type_name']) . '</strong><br><span style="font-family:Consolas,monospace;letter-spacing:1px;">' . e(Ticket::format($t['code'])) . '</span></td>'
                . '<td align="right" style="padding:12px 0;border-bottom:1px solid #e2e8f0;"><a href="' . e($link) . '" style="display:inline-block;padding:9px 18px;border-radius:999px;background:#0b1b2b;color:#ffffff;text-decoration:none;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:700;border:1px solid #c99550;">Ver bilhete</a></td></tr>';
            $text .= '- ' . $t['type_name'] . ' ' . Ticket::format($t['code']) . ': ' . $link . "\n";
        }
        $text .= "\nTodos os bilhetes e o recibo: " . $orderUrl . "\nApresente o código QR (no telemóvel ou impresso) à entrada.\n";

        $inner = '<p style="margin:0 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.7;color:#334155;">Olá ' . e($first) . ',</p>'
            . '<h1 style="margin:0 0 10px;font-family:Georgia,\'Times New Roman\',serif;font-size:26px;line-height:1.2;color:#0b1b2b;">Pagamento confirmado</h1>'
            . '<p style="margin:0 0 18px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.7;color:#334155;">Os seus bilhetes para <strong>' . e($order['event_title']) . '</strong> estão prontos.<br>'
            . e(pt_date_long($order['event_starts'])) . '<br>' . e(trim($order['event_venue'] . ', ' . $order['event_city'], ', ')) . '</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $rows . '</table>'
            . '<p style="margin:22px 0 8px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.7;color:#475569;">Abra cada bilhete e mostre o <strong>código QR</strong> à entrada (no telemóvel ou impresso). '
            . 'Pode voltar a ver tudo em qualquer altura: <a href="' . e($orderUrl) . '" style="color:#8a5e1f;font-weight:700;">página do pedido ' . e($order['ref']) . '</a>.</p>';

        $subject = 'Os seus bilhetes · ' . $order['event_title'];
        $html = '<!DOCTYPE html><html lang="pt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($subject) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f4f5f7;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f5f7;"><tr><td align="center" style="padding:28px 12px;">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e2e8f0;">'
            . '<tr><td style="background:#0b1b2b;padding:28px 34px 24px;border-bottom:4px solid #c99550;"><span style="font-family:Georgia,\'Times New Roman\',serif;font-size:28px;font-weight:700;color:#ffffff;">TAX <span style="color:#c99550;">TALK</span></span>'
            . '<div style="margin-top:6px;font-family:Arial,Helvetica,sans-serif;font-size:10px;font-weight:700;letter-spacing:2.4px;text-transform:uppercase;color:#c99550;">Bilhetes</div></td></tr>'
            . '<tr><td style="padding:32px 34px 14px;">' . $inner . '</td></tr>'
            . '<tr><td style="padding:20px 34px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.8;color:#64748b;">'
            . 'Precisa de ajuda? Responda a este e-mail ou escreva para ' . e(cfg('support_email')) . '.</td></tr></table></td></tr></table></body></html>';

        $res = Mailer::send($order['buyer_email'], $order['buyer_name'], $subject, $html, $text);
        if ($res[0]) {
            Db::exec('UPDATE bl_orders SET emailed_at = ? WHERE id = ?', [utc_now(), (int) $orderId]);
        } else {
            Log::write('e-mail dos bilhetes falhou (pedido ' . $order['ref'] . '): ' . $res[1]);
        }
        return $res;
    }
}
