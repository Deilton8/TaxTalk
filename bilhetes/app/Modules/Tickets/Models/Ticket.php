<?php
namespace App\Modules\Tickets\Models;

use App\Core\Db;

class Ticket
{
    public static function statuses()
    {
        return ['valid' => 'Válido', 'used' => 'Utilizado', 'void' => 'Anulado'];
    }

    /** ABCDEFGHJKMN -> ABCD-EFGH-JKMN */
    public static function format($code)
    {
        return implode('-', str_split((string) $code, 4));
    }

    /** Aceita o código escrito à mão ou o texto lido do QR (endereço do bilhete) e devolve só as 12 letras/números. */
    public static function normalize($input)
    {
        $s = trim((string) $input);
        if (preg_match('#/bilhete/([A-Za-z0-9\-]+)#', $s, $m)) {
            $s = $m[1];
        }
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
    }

    public static function forOrder($orderId)
    {
        return Db::all('SELECT t.*, tt.name AS type_name FROM bl_tickets t JOIN bl_ticket_types tt ON tt.id = t.ticket_type_id
                        WHERE t.order_id = ? ORDER BY t.id', [(int) $orderId]);
    }

    public static function findByCode($code)
    {
        return Db::one('SELECT t.*, tt.name AS type_name, e.title AS event_title, e.slug AS event_slug, e.starts_at AS event_starts,
                               e.venue AS event_venue, e.city AS event_city, o.buyer_name, o.ref AS order_ref
                        FROM bl_tickets t
                        JOIN bl_ticket_types tt ON tt.id = t.ticket_type_id
                        JOIN bl_events e ON e.id = t.event_id
                        JOIN bl_orders o ON o.id = t.order_id
                        WHERE t.code = ?', [(string) $code]);
    }

    public static function create($orderId, $eventId, $typeId)
    {
        for ($i = 0; $i < 8; $i++) {
            try {
                return Db::insert('INSERT INTO bl_tickets (code, order_id, event_id, ticket_type_id, status, created_at) VALUES (?, ?, ?, ?, \'valid\', ?)',
                    [rand_code(12), (int) $orderId, (int) $eventId, (int) $typeId, utc_now()]);
            } catch (\PDOException $e) {
                if ((string) $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Não foi possível gerar o código do bilhete.');
    }

    /**
     * Valida a entrada: marca o bilhete como utilizado (de forma atómica: nunca entra duas vezes).
     * $eventId > 0 limita à validação de um evento. Devolve ['state' => ok|used|void|notfound|wrong_event, 'ticket' => ...].
     */
    public static function checkIn($code, $adminId, $eventId = 0)
    {
        $code = self::normalize($code);
        if (strlen($code) !== 12) {
            return ['state' => 'notfound', 'ticket' => null];
        }
        $t = self::findByCode($code);
        if (!$t) {
            return ['state' => 'notfound', 'ticket' => null];
        }
        if ((int) $eventId > 0 && (int) $t['event_id'] !== (int) $eventId) {
            return ['state' => 'wrong_event', 'ticket' => $t];
        }
        if ($t['status'] === 'void') {
            return ['state' => 'void', 'ticket' => $t];
        }
        $n = Db::exec('UPDATE bl_tickets SET status = \'used\', checked_in_at = ?, checked_in_by = ? WHERE id = ? AND status = \'valid\'',
            [utc_now(), (int) $adminId, (int) $t['id']]);
        $t = self::findByCode($code);
        return ['state' => $n === 1 ? 'ok' : 'used', 'ticket' => $t];
    }
}
