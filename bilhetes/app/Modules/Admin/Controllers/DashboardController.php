<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Modules\Checkout\Models\Order;

class DashboardController extends Controller
{
    public function index(Request $req, array $params)
    {
        if (!Auth::can('admin')) {
            $this->redirect('/admin/portaria');    // a equipa da portaria só vê a validação de entradas
        }
        Order::releaseExpired();
        $kpi = [
            'revenue' => (float) Db::value('SELECT COALESCE(SUM(total), 0) FROM bl_orders WHERE status = \'paid\''),
            'orders'  => (int) Db::value('SELECT COUNT(*) FROM bl_orders WHERE status = \'paid\''),
            'tickets' => (int) Db::value('SELECT COUNT(*) FROM bl_tickets WHERE status <> \'void\''),
            'used'    => (int) Db::value('SELECT COUNT(*) FROM bl_tickets WHERE status = \'used\''),
            'review'  => (int) Db::value('SELECT COUNT(*) FROM bl_orders WHERE status = \'review\''),
            'pending' => (int) Db::value('SELECT COUNT(*) FROM bl_orders WHERE status = \'pending\' AND reserved_until > ?', [utc_now()]),
        ];
        $events = Db::all('SELECT e.id, e.title, e.starts_at, e.status,
              (SELECT COALESCE(SUM(capacity), 0) FROM bl_ticket_types WHERE event_id = e.id AND active = 1) AS cap,
              (SELECT COUNT(*) FROM bl_tickets WHERE event_id = e.id AND status <> \'void\') AS sold,
              (SELECT COUNT(*) FROM bl_tickets WHERE event_id = e.id AND status = \'used\') AS used,
              (SELECT COALESCE(SUM(total), 0) FROM bl_orders WHERE event_id = e.id AND status = \'paid\') AS revenue
            FROM bl_events e WHERE e.status <> \'cancelled\' AND e.starts_at >= ? ORDER BY e.starts_at ASC LIMIT 8', [gmdate('Y-m-d H:i:s', time() - 86400)]);
        $recent = Db::all('SELECT o.id, o.ref, o.buyer_name, o.total, o.status, o.created_at, e.title AS event_title
                           FROM bl_orders o JOIN bl_events e ON e.id = o.event_id ORDER BY o.id DESC LIMIT 8');
        $this->view('Admin::dashboard', ['kpi' => $kpi, 'events' => $events, 'recent' => $recent, 'title' => 'Painel', 'active' => 'dashboard'], 'layouts/admin');
    }
}
