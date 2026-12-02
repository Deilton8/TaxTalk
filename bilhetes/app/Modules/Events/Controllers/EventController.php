<?php
namespace App\Modules\Events\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Modules\Checkout\Models\Order;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\TicketType;

class EventController extends Controller
{
    public function index(Request $req, array $params)
    {
        Order::releaseExpired();
        $events = Event::listPublic();
        foreach ($events as &$ev) {
            $types = TicketType::forEvent($ev['id'], true);
            $ev['min_price'] = null;
            $ev['has_open']  = false;
            foreach ($types as $t) {
                $state = TicketType::state($t);
                if ($state === 'open') {
                    $ev['has_open'] = true;
                    if ($ev['min_price'] === null || (float) $t['price'] < $ev['min_price']) {
                        $ev['min_price'] = (float) $t['price'];
                    }
                }
            }
        }
        unset($ev);
        $this->view('Events::index', ['events' => $events, 'title' => 'Eventos e bilhetes']);
    }

    public function show(Request $req, array $params)
    {
        Order::releaseExpired();
        $ev = Event::findBySlug($params['slug']);
        if (!$ev || ($ev['status'] === 'draft' && !Auth::can('admin'))) {
            $this->notFound('Este evento não existe ou ainda não foi publicado.');
        }
        $types = TicketType::forEvent($ev['id'], true);
        foreach ($types as &$t) {
            $t['state']   = TicketType::state($t);
            $t['max_qty'] = $t['state'] === 'open' ? TicketType::maxQty($t) : 0;
        }
        unset($t);
        $this->view('Events::show', [
            'ev'      => $ev,
            'types'   => $types,
            'onSale'  => Event::onSale($ev),
            'preview' => $ev['status'] === 'draft',
            'title'   => $ev['title'],
            'metaDescription' => $ev['summary'],
        ]);
    }
}
