<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Modules\Checkout\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Services\TicketIssuer;

class OrdersController extends Controller
{
    public function index(Request $req, array $params)
    {
        Order::releaseExpired();
        $status  = $req->input('status');
        $eventId = (int) $req->input('event', '0');
        $q       = $req->input('q');
        $where   = [];
        $p       = [];
        if (isset(Order::statuses()[$status])) {
            $where[] = 'o.status = ?';
            $p[]     = $status;
        }
        if ($eventId > 0) {
            $where[] = 'o.event_id = ?';
            $p[]     = $eventId;
        }
        if ($q !== '') {
            $where[] = '(o.ref LIKE ? OR o.buyer_email LIKE ? OR o.buyer_name LIKE ? OR o.msisdn LIKE ?)';
            $like    = '%' . str_replace(['%', '_'], '', $q) . '%';
            array_push($p, $like, $like, $like, $like);
        }
        $w     = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $page  = max(1, (int) $req->input('page', '1'));
        $per   = 25;
        $total = (int) Db::value('SELECT COUNT(*) FROM bl_orders o' . $w, $p);
        $rows  = Db::all('SELECT o.*, e.title AS event_title FROM bl_orders o JOIN bl_events e ON e.id = o.event_id' . $w
            . ' ORDER BY o.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p);
        $counts = [];
        foreach (Db::all('SELECT status, COUNT(*) AS c FROM bl_orders GROUP BY status') as $r) {
            $counts[$r['status']] = (int) $r['c'];
        }
        $this->view('Admin::orders', [
            'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'counts' => $counts,
            'status' => $status, 'eventId' => $eventId, 'q' => $q,
            'events' => Db::all('SELECT id, title FROM bl_events ORDER BY starts_at DESC'),
            'title' => 'Pedidos', 'active' => 'orders',
        ], 'layouts/admin');
    }

    public function show(Request $req, array $params)
    {
        $order = Order::find((int) $params['id']);
        if (!$order) {
            $this->notFound('Pedido não encontrado.');
        }
        $this->view('Admin::order', [
            'order'    => $order,
            'items'    => Order::items($order['id']),
            'payments' => Payment::forOrder($order['id']),
            'tickets'  => Ticket::forOrder($order['id']),
            'audit'    => Db::all('SELECT a.*, u.name AS admin_name FROM bl_audit a LEFT JOIN bl_admins u ON u.id = a.admin_id
                                   WHERE a.entity = \'order\' AND a.entity_id = ? ORDER BY a.id DESC LIMIT 20', [(int) $order['id']]),
            'title'    => 'Pedido ' . $order['ref'], 'active' => 'orders',
        ], 'layouts/admin');
    }

    public function action(Request $req, array $params)
    {
        $id    = (int) $params['id'];
        $order = Order::find($id);
        if (!$order) {
            $this->notFound('Pedido não encontrado.');
        }
        $act = $req->input('act');
        if ($act === 'markpaid' && in_array($order['status'], ['pending', 'review', 'expired'], true)) {
            $note = one_line($req->input('note'), 200);
            if (mb_strlen($note, 'UTF-8') < 5) {
                $this->flash('err', 'Indique a justificação (ex.: ID da transacção M-Pesa confirmada no portal).');
            } elseif (TicketIssuer::settle($id, 'manual')) {
                Audit::log('order_manual_paid', 'order', $id, $note);
                $this->flash('ok', 'Pedido marcado como pago. Bilhetes emitidos e enviados por e-mail.');
            }
        } elseif ($act === 'cancel' && $order['status'] !== 'cancelled') {
            TicketIssuer::cancel($id);
            Audit::log('order_cancel', 'order', $id, one_line($req->input('note'), 200));
            $this->flash('ok', 'Pedido cancelado e bilhetes anulados.');
        } elseif ($act === 'resend' && $order['status'] === 'paid') {
            $r = TicketIssuer::sendEmail($id);
            $this->flash($r[0] ? 'ok' : 'err', $r[0] ? 'E-mail reenviado.' : 'Falha no envio: ' . $r[1]);
        } elseif ($act === 'reopen' && in_array($order['status'], ['review', 'expired'], true)) {
            // confirmado que NÃO foi cobrado: volta a "por pagar" com nova reserva
            Db::exec('UPDATE bl_payments SET status = \'failed\', updated_at = ? WHERE order_id = ? AND status IN (\'unknown\', \'initiated\')', [utc_now(), $id]);
            Db::exec('UPDATE bl_orders SET status = \'pending\', reserved_until = ?, updated_at = ? WHERE id = ?',
                [gmdate('Y-m-d H:i:s', time() + 900), utc_now(), $id]);
            Audit::log('order_reopen', 'order', $id, 'Confirmado que não houve cobrança');
            $this->flash('ok', 'Pedido reaberto por 15 minutos. O cliente pode tentar pagar de novo.');
        } else {
            $this->flash('err', 'Acção não permitida para o estado actual do pedido.');
        }
        $this->redirect('/admin/pedidos/' . $id);
    }
}
