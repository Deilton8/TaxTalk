<?php
namespace App\Modules\Events\Models;

use App\Core\Db;

class TicketType
{
    public static function find($id)
    {
        return Db::one('SELECT * FROM bl_ticket_types WHERE id = ?', [(int) $id]);
    }

    /**
     * Tipos de bilhete de um evento com a disponibilidade calculada:
     * sold = bilhetes de pedidos pagos; held = reservados (pedidos pendentes dentro do prazo ou em revisão).
     */
    public static function forEvent($eventId, $onlyActive = false)
    {
        $sql = 'SELECT tt.*,
            COALESCE((SELECT SUM(oi.qty) FROM bl_order_items oi JOIN bl_orders o ON o.id = oi.order_id
                      WHERE oi.ticket_type_id = tt.id AND o.status = \'paid\'), 0) AS sold,
            COALESCE((SELECT SUM(oi.qty) FROM bl_order_items oi JOIN bl_orders o ON o.id = oi.order_id
                      WHERE oi.ticket_type_id = tt.id AND ((o.status = \'pending\' AND o.reserved_until > ?) OR o.status = \'review\')), 0) AS held
            FROM bl_ticket_types tt WHERE tt.event_id = ?' . ($onlyActive ? ' AND tt.active = 1' : '') . ' ORDER BY tt.sort ASC, tt.id ASC';
        $rows = Db::all($sql, [utc_now(), (int) $eventId]);
        foreach ($rows as &$r) {
            $r['sold']      = (int) $r['sold'];
            $r['held']      = (int) $r['held'];
            $r['available'] = max(0, (int) $r['capacity'] - $r['sold'] - $r['held']);
        }
        unset($r);
        return $rows;
    }

    /** open | soldout | not_started | ended | inactive */
    public static function state(array $tt)
    {
        $now = utc_now();
        if (!(int) $tt['active']) {
            return 'inactive';
        }
        if ($tt['sale_start'] && $tt['sale_start'] > $now) {
            return 'not_started';
        }
        if ($tt['sale_end'] && $tt['sale_end'] < $now) {
            return 'ended';
        }
        if ($tt['available'] <= 0) {
            return 'soldout';
        }
        return 'open';
    }

    public static function stateLabel($state)
    {
        $m = ['open' => 'À venda', 'soldout' => 'Esgotado', 'not_started' => 'Vendas ainda não abriram', 'ended' => 'Vendas encerradas', 'inactive' => 'Indisponível'];
        return isset($m[$state]) ? $m[$state] : $state;
    }

    /** Máximo que o cliente pode comprar deste tipo numa só compra. */
    public static function maxQty(array $tt)
    {
        return max(0, min((int) $tt['max_per_order'], (int) $tt['available'], (int) cfg('order.max_per_order', 10)));
    }

    public static function save(array $d, $id = 0)
    {
        if ((int) $id > 0) {
            Db::exec('UPDATE bl_ticket_types SET name = ?, description = ?, price = ?, capacity = ?, max_per_order = ?, sale_start = ?, sale_end = ?, active = ?, sort = ? WHERE id = ?',
                [$d['name'], $d['description'], $d['price'], $d['capacity'], $d['max_per_order'], $d['sale_start'], $d['sale_end'], $d['active'], $d['sort'], (int) $id]);
            return (int) $id;
        }
        return Db::insert('INSERT INTO bl_ticket_types (event_id, name, description, price, capacity, max_per_order, sale_start, sale_end, active, sort, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [(int) $d['event_id'], $d['name'], $d['description'], $d['price'], $d['capacity'], $d['max_per_order'], $d['sale_start'], $d['sale_end'], $d['active'], $d['sort'], utc_now()]);
    }

    /** Só se pode apagar um tipo que nunca foi incluído num pedido. */
    public static function delete($id)
    {
        if ((int) Db::value('SELECT COUNT(*) FROM bl_order_items WHERE ticket_type_id = ?', [(int) $id]) > 0) {
            return false;
        }
        Db::exec('DELETE FROM bl_ticket_types WHERE id = ?', [(int) $id]);
        return true;
    }
}
