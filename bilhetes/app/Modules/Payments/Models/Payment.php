<?php
namespace App\Modules\Payments\Models;

use App\Core\Db;

class Payment
{
    public static function statuses()
    {
        return ['initiated' => 'Em curso', 'success' => 'Pago', 'failed' => 'Falhou', 'unknown' => 'Em dúvida'];
    }

    public static function find($id)
    {
        return Db::one('SELECT * FROM bl_payments WHERE id = ?', [(int) $id]);
    }

    public static function byRef($ref)
    {
        return Db::one('SELECT * FROM bl_payments WHERE third_party_ref = ?', [(string) $ref]);
    }

    public static function forOrder($orderId)
    {
        return Db::all('SELECT * FROM bl_payments WHERE order_id = ? ORDER BY id DESC', [(int) $orderId]);
    }

    public static function lastForOrder($orderId)
    {
        return Db::one('SELECT * FROM bl_payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [(int) $orderId]);
    }

    /** Há um pagamento iniciado há menos de 150 segundos (evita cobrar duas vezes num duplo clique)? */
    public static function inflight($orderId)
    {
        return (int) Db::value('SELECT COUNT(*) FROM bl_payments WHERE order_id = ? AND status = \'initiated\' AND created_at > ?',
            [(int) $orderId, gmdate('Y-m-d H:i:s', time() - 150)]) > 0;
    }

    /** Cria a tentativa de pagamento com uma referência única (ThirdPartyReference). */
    public static function create($orderId, $msisdn, $amount)
    {
        $now = utc_now();
        for ($i = 0; $i < 6; $i++) {
            try {
                $id = Db::insert('INSERT INTO bl_payments (order_id, third_party_ref, msisdn, amount, status, created_at, updated_at) VALUES (?, ?, ?, ?, \'initiated\', ?, ?)',
                    [(int) $orderId, 'P' . rand_code(11), (string) $msisdn, number_format((float) $amount, 2, '.', ''), $now, $now]);
                return self::find($id);
            } catch (\PDOException $e) {
                if ((string) $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Não foi possível gerar a referência do pagamento.');
    }

    public static function update($id, array $f)
    {
        $allowed = ['status', 'conversation_id', 'transaction_id', 'response_code', 'response_desc', 'http_status'];
        $sets    = [];
        $params  = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $f)) {
                $sets[]   = $col . ' = ?';
                $params[] = $f[$col];
            }
        }
        if (!$sets) {
            return;
        }
        $sets[]   = 'updated_at = ?';
        $params[] = utc_now();
        $params[] = (int) $id;
        Db::exec('UPDATE bl_payments SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }
}
