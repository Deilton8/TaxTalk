<?php
namespace App\Modules\Tickets\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Throttle;
use App\Modules\Checkout\Models\Order;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Services\TicketIssuer;

class TicketController extends Controller
{
    /** Página do pedido: estado e bilhetes. Acesso pela referência + token secreto. */
    public function order(Request $req, array $params)
    {
        Order::releaseExpired();
        $order = Order::findByRef($params['ref'], $params['token']);
        if (!$order) {
            $this->notFound('Pedido não encontrado.');
        }
        $this->view('Tickets::order', [
            'order'   => $order,
            'items'   => Order::items($order['id']),
            'tickets' => $order['status'] === 'paid' ? Ticket::forOrder($order['id']) : [],
            'title'   => 'Pedido ' . $order['ref'],
            'noindex' => true,
        ]);
    }

    public function resend(Request $req, array $params)
    {
        $order = Order::findByRef($params['ref'], $params['token']);
        if (!$order || $order['status'] !== 'paid') {
            $this->notFound('Pedido não encontrado.');
        }
        if (Throttle::limited('bl-resend:' . $order['id'], 3, 3600)) {
            $this->flash('err', 'Já reenviámos o e-mail há pouco. Tente novamente dentro de uma hora.');
        } else {
            $r = TicketIssuer::sendEmail((int) $order['id']);
            $this->flash($r[0] ? 'ok' : 'err', $r[0] ? 'E-mail reenviado para ' . $order['buyer_email'] . '.' : 'Não foi possível enviar o e-mail agora. Guarde esta página: os bilhetes estão aqui.');
        }
        $this->redirect('/pedido/' . $order['ref'] . '/' . $order['token']);
    }

    /** Página de um bilhete (com QR). O código de 12 caracteres é o segredo de acesso. */
    public function show(Request $req, array $params)
    {
        $code = Ticket::normalize($params['code']);
        $t    = strlen($code) === 12 ? Ticket::findByCode($code) : null;
        if (!$t) {
            $this->notFound('Bilhete não encontrado.');
        }
        $this->view('Tickets::ticket', ['t' => $t, 'title' => 'Bilhete ' . Ticket::format($t['code']), 'noindex' => true]);
    }
}
