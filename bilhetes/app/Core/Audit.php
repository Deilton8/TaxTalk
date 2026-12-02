<?php
namespace App\Core;

class Audit
{
    /** Regista uma acção sensível (quem, o quê, quando). */
    public static function log($act, $entity = '', $entityId = null, $detail = '')
    {
        try {
            $u = Auth::user();
            Db::exec('INSERT INTO bl_audit (admin_id, act, entity, entity_id, detail, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$u ? (int) $u['id'] : null, $act, $entity, $entityId, mb_substr((string) $detail, 0, 400, 'UTF-8'), utc_now()]);
        } catch (\Throwable $e) {
            Log::write('audit: ' . $e->getMessage());
        }
    }
}
