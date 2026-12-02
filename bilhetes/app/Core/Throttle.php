<?php
namespace App\Core;

/** Limites de pedidos (guardados na base de dados). */
class Throttle
{
    public static function hits($key, $window)
    {
        $row = Db::one('SELECT hits, win_start FROM bl_throttle WHERE k = ?', [hash('sha256', (string) $key)]);
        if (!$row || (int) $row['win_start'] < time() - (int) $window) {
            return 0;
        }
        return (int) $row['hits'];
    }

    public static function hit($key, $window)
    {
        $k   = hash('sha256', (string) $key);
        $now = time();
        $row = Db::one('SELECT hits, win_start FROM bl_throttle WHERE k = ?', [$k]);
        if (!$row || (int) $row['win_start'] < $now - (int) $window) {
            Db::exec('REPLACE INTO bl_throttle (k, hits, win_start) VALUES (?, 1, ?)', [$k, $now]);
        } else {
            Db::exec('UPDATE bl_throttle SET hits = hits + 1 WHERE k = ?', [$k]);
        }
        if (mt_rand(1, 80) === 1) {
            Db::exec('DELETE FROM bl_throttle WHERE win_start < ?', [$now - 86400]);
        }
    }

    public static function reset($key)
    {
        Db::exec('DELETE FROM bl_throttle WHERE k = ?', [hash('sha256', (string) $key)]);
    }

    /** Conta o pedido e devolve true se o limite já foi excedido. */
    public static function limited($key, $limit, $window)
    {
        if (self::hits($key, $window) >= (int) $limit) {
            return true;
        }
        self::hit($key, $window);
        return false;
    }
}
