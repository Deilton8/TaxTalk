<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Modules\Tickets\Models\Ticket;

class ReportsController extends Controller
{
    private function cell($v)
    {
        $v = (string) $v;
        return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;   // protege contra fórmulas no Excel
    }

    /** CSV de participantes (?tipo=bilhetes) ou de pedidos (?tipo=pedidos), opcionalmente de um evento (?event=ID). */
    public function export(Request $req, array $params)
    {
        $eventId = (int) $req->input('event', '0');
        $tipo    = $req->input('tipo') === 'pedidos' ? 'pedidos' : 'bilhetes';
        $out     = fopen('php://output', 'w');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $tipo . '-taxtalk-' . gmdate('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        fwrite($out, "\xEF\xBB\xBF");
        if ($tipo === 'pedidos') {
            fputcsv($out, ['pedido', 'evento', 'estado', 'comprador', 'email', 'telefone_mpesa', 'total_MT', 'pago_via', 'pago_em', 'criado_em'], ';', '"', '\\');
            $rows = Db::all('SELECT o.*, e.title AS event_title FROM bl_orders o JOIN bl_events e ON e.id = o.event_id'
                . ($eventId > 0 ? ' WHERE o.event_id = ?' : '') . ' ORDER BY o.id ASC', $eventId > 0 ? [$eventId] : []);
            foreach ($rows as $r) {
                fputcsv($out, [$r['ref'], $this->cell($r['event_title']), $r['status'], $this->cell($r['buyer_name']), $this->cell($r['buyer_email']),
                    $r['msisdn'], $r['total'], $r['paid_via'], $r['paid_at'], $r['created_at']], ';', '"', '\\');
            }
        } else {
            fputcsv($out, ['codigo', 'evento', 'tipo', 'titular', 'email', 'telefone', 'pedido', 'estado', 'entrada_em'], ';', '"', '\\');
            $rows = Db::all('SELECT t.code, t.status, t.checked_in_at, tt.name AS type_name, e.title AS event_title, o.buyer_name, o.buyer_email, o.msisdn, o.ref
                             FROM bl_tickets t JOIN bl_ticket_types tt ON tt.id = t.ticket_type_id JOIN bl_events e ON e.id = t.event_id JOIN bl_orders o ON o.id = t.order_id'
                . ($eventId > 0 ? ' WHERE t.event_id = ?' : '') . ' ORDER BY t.id ASC', $eventId > 0 ? [$eventId] : []);
            foreach ($rows as $r) {
                fputcsv($out, [Ticket::format($r['code']), $this->cell($r['event_title']), $this->cell($r['type_name']), $this->cell($r['buyer_name']),
                    $this->cell($r['buyer_email']), $r['msisdn'], $r['ref'], $r['status'], $r['checked_in_at']], ';', '"', '\\');
            }
        }
        fclose($out);
        exit;
    }
}
