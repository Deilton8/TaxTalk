<?php
namespace App\Modules\Events\Models;

use App\Core\Db;

class Event
{
    public static function statuses()
    {
        return ['draft' => 'Rascunho', 'published' => 'Publicado', 'cancelled' => 'Cancelado'];
    }

    public static function find($id)
    {
        return Db::one('SELECT * FROM bl_events WHERE id = ?', [(int) $id]);
    }

    public static function findBySlug($slug)
    {
        return Db::one('SELECT * FROM bl_events WHERE slug = ?', [(string) $slug]);
    }

    /** O evento já terminou? (sem hora de fim, considera-se terminado 6 horas depois do início) */
    public static function isOver(array $ev)
    {
        $end = $ev['ends_at'] ? $ev['ends_at'] : gmdate('Y-m-d H:i:s', strtotime($ev['starts_at'] . ' UTC') + 6 * 3600);
        return $end < utc_now();
    }

    /** Há vendas abertas? (publicado e ainda não terminou) */
    public static function onSale(array $ev)
    {
        return $ev['status'] === 'published' && !self::isOver($ev);
    }

    /** Eventos publicados que ainda não terminaram, por ordem de data. */
    public static function listPublic()
    {
        return Db::all('SELECT * FROM bl_events WHERE status = \'published\'
                        AND COALESCE(ends_at, DATE_ADD(starts_at, INTERVAL 6 HOUR)) >= ? ORDER BY starts_at ASC', [utc_now()]);
    }

    /** Todos (painel), com contagem de bilhetes vendidos. */
    public static function listAdmin()
    {
        return Db::all('SELECT e.*,
              (SELECT COUNT(*) FROM bl_tickets t WHERE t.event_id = e.id AND t.status <> \'void\') AS tickets_sold,
              (SELECT COUNT(*) FROM bl_tickets t WHERE t.event_id = e.id AND t.status = \'used\') AS tickets_used,
              (SELECT COALESCE(SUM(o.total), 0) FROM bl_orders o WHERE o.event_id = e.id AND o.status = \'paid\') AS revenue
            FROM bl_events e ORDER BY e.starts_at DESC');
    }

    public static function uniqueSlug($title, $ignoreId = 0)
    {
        $base = slugify($title);
        $slug = $base;
        $i    = 2;
        while (Db::value('SELECT COUNT(*) FROM bl_events WHERE slug = ? AND id <> ?', [$slug, (int) $ignoreId]) > 0) {
            $slug = mb_substr($base, 0, 74, 'UTF-8') . '-' . $i++;
        }
        return $slug;
    }

    /** $d: title, summary, description, venue, city, starts_at, ends_at, image, status. Devolve o id. */
    public static function save(array $d, $id = 0)
    {
        $now = utc_now();
        if ((int) $id > 0) {
            Db::exec('UPDATE bl_events SET title = ?, summary = ?, description = ?, venue = ?, city = ?, starts_at = ?, ends_at = ?, image = ?, status = ?, updated_at = ? WHERE id = ?',
                [$d['title'], $d['summary'], $d['description'], $d['venue'], $d['city'], $d['starts_at'], $d['ends_at'], $d['image'], $d['status'], $now, (int) $id]);
            return (int) $id;
        }
        return Db::insert('INSERT INTO bl_events (slug, title, summary, description, venue, city, starts_at, ends_at, image, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [self::uniqueSlug($d['title']), $d['title'], $d['summary'], $d['description'], $d['venue'], $d['city'], $d['starts_at'], $d['ends_at'], $d['image'], $d['status'], $now, $now]);
    }

    /** Só é possível apagar eventos sem pedidos. */
    public static function delete($id)
    {
        if ((int) Db::value('SELECT COUNT(*) FROM bl_orders WHERE event_id = ?', [(int) $id]) > 0) {
            return false;
        }
        Db::exec('DELETE FROM bl_events WHERE id = ?', [(int) $id]);
        return true;
    }
}
