<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Modules\Tickets\Models\Ticket;

class CheckinController extends Controller
{
    public function index(Request $req, array $params)
    {
        $events = Db::all('SELECT id, title, starts_at FROM bl_events WHERE status = \'published\' AND starts_at >= ? ORDER BY starts_at ASC LIMIT 30',
            [gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);
        $sel   = (int) $req->input('event', '0');
        if ($sel === 0 && $events) {
            $sel = (int) $events[0]['id'];
        }
        $stats = ['sold' => 0, 'used' => 0];
        if ($sel > 0) {
            $stats['sold'] = (int) Db::value('SELECT COUNT(*) FROM bl_tickets WHERE event_id = ? AND status <> \'void\'', [$sel]);
            $stats['used'] = (int) Db::value('SELECT COUNT(*) FROM bl_tickets WHERE event_id = ? AND status = \'used\'', [$sel]);
        }
        $this->view('Admin::checkin', ['events' => $events, 'sel' => $sel, 'stats' => $stats, 'title' => 'Portaria', 'active' => 'checkin',
            'scripts' => ['js/checkin.js']], 'layouts/admin');
    }

    /** POST (JSON) — valida e regista a entrada de um bilhete. */
    public function validate(Request $req, array $params)
    {
        $u    = Auth::user();
        $code = $req->input('code');
        $r    = Ticket::checkIn($code, (int) $u['id'], (int) $req->input('event_id', '0'));
        $t    = $r['ticket'];
        $this->json([
            'ok'    => true,
            'state' => $r['state'],
            'code'  => $t ? Ticket::format($t['code']) : Ticket::normalize($code),
            'ticket' => $t ? [
                'type_name' => $t['type_name'], 'buyer_name' => $t['buyer_name'], 'event_title' => $t['event_title'],
                'checked_in_local' => $t['checked_in_at'] ? local_fmt($t['checked_in_at'], 'H:i') : '',
            ] : null,
        ]);
    }
}
