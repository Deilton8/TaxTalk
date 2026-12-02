<?php
namespace App\Modules\Checkout\Models;

use App\Core\Db;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\TicketType;

class Order
{
    public static function statuses()
    {
        return ['pending' => 'Por pagar', 'review' => 'Em verificação', 'paid' => 'Pago', 'expired' => 'Expirado', 'cancelled' => 'Cancelado'];
    }

    public static function find($id)
    {
        return Db::one('SELECT o.*, e.title AS event_title, e.slug AS event_slug, e.starts_at AS event_starts, e.venue AS event_venue, e.city AS event_city
                        FROM bl_orders o JOIN bl_events e ON e.id = o.event_id WHERE o.id = ?', [(int) $id]);
    }

    /** Pedido pela referência + token secreto do endereço (nunca só pela referência). */
    public static function findByRef($ref, $token)
    {
        $row = Db::one('SELECT o.*, e.title AS event_title, e.slug AS event_slug, e.starts_at AS event_starts, e.venue AS event_venue, e.city AS event_city
                        FROM bl_orders o JOIN bl_events e ON e.id = o.event_id WHERE o.ref = ?', [(string) $ref]);
        if (!$row || !hash_equals((string) $row['token'], (string) $token)) {
            return null;
        }
        return $row;
    }

    public static function items($orderId)
    {
        return Db::all('SELECT oi.*, tt.name AS type_name FROM bl_order_items oi JOIN bl_ticket_types tt ON tt.id = oi.ticket_type_id
                        WHERE oi.order_id = ? ORDER BY oi.id', [(int) $orderId]);
    }

    /**
     * Cria o pedido e reserva os bilhetes. $qty = [id_tipo => quantidade]. $buyer: name, email, msisdn.
     * Os tipos de bilhete são bloqueados durante a verificação (evita vender o mesmo bilhete duas vezes).
     * Devolve [true, pedido] ou [false, mensagem].
     */
    public static function create($eventId, array $qty, array $buyer)
    {
        $ev = Event::find($eventId);
        if (!$ev || !Event::onSale($ev)) {
            return [false, 'As vendas deste evento não estão abertas.'];
        }
        Db::begin();
        try {
            Db::all('SELECT id FROM bl_ticket_types WHERE event_id = ? FOR UPDATE', [(int) $eventId]);
            $types = [];
            foreach (TicketType::forEvent($eventId, false) as $t) {
                $types[(int) $t['id']] = $t;
            }
            $lines = [];
            $total = 0.0;
            $count = 0;
            foreach ($qty as $tid => $n) {
                $tid = (int) $tid;
                $n   = (int) $n;
                if ($n <= 0) {
                    continue;
                }
                if (!isset($types[$tid])) {
                    Db::rollback();
                    return [false, 'Tipo de bilhete inválido.'];
                }
                $t = $types[$tid];
                if (TicketType::state($t) !== 'open') {
                    Db::rollback();
                    return [false, '«' . $t['name'] . '» já não está disponível.'];
                }
                if ($n > TicketType::maxQty($t)) {
                    Db::rollback();
                    $left = TicketType::maxQty($t);
                    return [false, $left > 0 ? 'Só pode comprar até ' . $left . ' bilhete(s) de «' . $t['name'] . '».' : '«' . $t['name'] . '» esgotou.'];
                }
                $lines[] = [$tid, $n, (float) $t['price']];
                $total  += $n * (float) $t['price'];
                $count  += $n;
            }
            if (!$lines) {
                Db::rollback();
                return [false, 'Escolha pelo menos um bilhete.'];
            }
            if ($count > (int) cfg('order.max_per_order', 10)) {
                Db::rollback();
                return [false, 'O máximo é de ' . (int) cfg('order.max_per_order', 10) . ' bilhetes por compra.'];
            }
            $now     = utc_now();
            $until   = gmdate('Y-m-d H:i:s', time() + 60 * max(5, (int) cfg('order.reserve_minutes', 15)));
            $orderId = 0;
            for ($try = 0; $try < 6 && $orderId === 0; $try++) {
                try {
                    $orderId = Db::insert('INSERT INTO bl_orders (ref, token, event_id, buyer_name, buyer_email, buyer_phone, msisdn, total, status, reserved_until, ip_hash, created_at, updated_at)
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?, ?, ?, ?)',
                        ['TT' . rand_code(8), bin2hex(random_bytes(12)), (int) $eventId, $buyer['name'], $buyer['email'], $buyer['msisdn'], $buyer['msisdn'],
                            number_format($total, 2, '.', ''), $until, ip_hash(), $now, $now]);
                } catch (\PDOException $e) {
                    if ((string) $e->getCode() !== '23000') {
                        throw $e;   // só repete se a referência já existir
                    }
                }
            }
            if ($orderId === 0) {
                throw new \RuntimeException('Não foi possível gerar a referência do pedido.');
            }
            foreach ($lines as $l) {
                Db::exec('INSERT INTO bl_order_items (order_id, ticket_type_id, qty, unit_price) VALUES (?, ?, ?, ?)',
                    [$orderId, $l[0], $l[1], number_format($l[2], 2, '.', '')]);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
        return [true, self::find($orderId)];
    }

    /**
     * Manutenção feita de forma oportunista (em cada visita às páginas públicas):
     *  - pagamentos "em curso" há mais de 5 minutos passam a "em dúvida" e o pedido vai para verificação;
     *  - pedidos por pagar cujo prazo de reserva acabou (e sem pagamento em dúvida) passam a "expirados".
     */
    public static function releaseExpired()
    {
        $now   = utc_now();
        $stale = Db::all('SELECT id, order_id FROM bl_payments WHERE status = \'initiated\' AND created_at < ?', [gmdate('Y-m-d H:i:s', time() - 300)]);
        foreach ($stale as $p) {
            Db::exec('UPDATE bl_payments SET status = \'unknown\', updated_at = ? WHERE id = ? AND status = \'initiated\'', [$now, (int) $p['id']]);
            Db::exec('UPDATE bl_orders SET status = \'review\', updated_at = ? WHERE id = ? AND status = \'pending\'', [$now, (int) $p['order_id']]);
        }
        Db::exec('UPDATE bl_orders SET status = \'expired\', updated_at = ? WHERE status = \'pending\' AND reserved_until < ?
                  AND NOT EXISTS (SELECT 1 FROM bl_payments p WHERE p.order_id = bl_orders.id AND p.status IN (\'initiated\', \'unknown\'))', [$now, $now]);
    }
}
