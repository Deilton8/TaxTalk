<?php
namespace App\Modules\Checkout\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Throttle;
use App\Modules\Checkout\Models\Order;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\TicketType;
use App\Modules\Payments\Services\MpesaGateway;
use App\Modules\Tickets\Services\TicketIssuer;

class CheckoutController extends Controller
{
    /** POST /comprar — guarda a escolha de bilhetes na sessão e segue para os dados do comprador. */
    public function cart(Request $req, array $params)
    {
        $ev = Event::find((int) $req->input('event_id', '0'));
        if (!$ev || !Event::onSale($ev)) {
            $this->flash('err', 'As vendas deste evento não estão abertas.');
            $this->redirect('/');
        }
        $qty = [];
        foreach ($req->arr('qty') as $tid => $n) {
            $n = (int) $n;
            if ($n > 0) {
                $qty[(int) $tid] = min($n, 50);
            }
        }
        if (!$qty) {
            $this->flash('err', 'Escolha pelo menos um bilhete.');
            $this->redirect('/evento/' . $ev['slug']);
        }
        Session::set('cart', ['event_id' => (int) $ev['id'], 'qty' => $qty]);
        $this->redirect('/checkout');
    }

    /** Linhas do carrinho com preços actuais da base de dados. Devolve [evento, linhas, total] ou null. */
    private function cartData()
    {
        $cart = Session::get('cart');
        if (!is_array($cart) || empty($cart['qty'])) {
            return null;
        }
        $ev = Event::find((int) $cart['event_id']);
        if (!$ev || !Event::onSale($ev)) {
            return null;
        }
        Order::releaseExpired();
        $byId = [];
        foreach (TicketType::forEvent($ev['id'], false) as $t) {
            $byId[(int) $t['id']] = $t;
        }
        $lines = [];
        $total = 0.0;
        foreach ($cart['qty'] as $tid => $n) {
            if (!isset($byId[$tid])) {
                return null;
            }
            $t = $byId[$tid];
            if (TicketType::state($t) !== 'open' || (int) $n > TicketType::maxQty($t)) {
                return null;
            }
            $lines[] = ['type' => $t, 'qty' => (int) $n, 'subtotal' => (int) $n * (float) $t['price']];
            $total  += (int) $n * (float) $t['price'];
        }
        return [$ev, $lines, $total];
    }

    public function form(Request $req, array $params)
    {
        $data = $this->cartData();
        if ($data === null) {
            $this->flash('err', 'A sua selecção expirou ou já não está disponível. Escolha os bilhetes novamente.');
            $this->redirect('/');
        }
        $this->view('Checkout::form', ['ev' => $data[0], 'lines' => $data[1], 'total' => $data[2], 'title' => 'Finalizar compra', 'errors' => [], 'noindex' => true]);
    }

    public function submit(Request $req, array $params)
    {
        $data = $this->cartData();
        if ($data === null) {
            $this->flash('err', 'A sua selecção expirou ou já não está disponível. Escolha os bilhetes novamente.');
            $this->redirect('/');
        }
        list($ev, $lines, $total) = $data;

        // anti-spam: campo-armadilha e limite por IP
        if ($req->input('website') !== '') {
            $this->redirect('/');
        }
        if (Throttle::limited('bl-order-ip:' . client_ip(), 12, 3600)) {
            $this->flash('err', 'Demasiados pedidos deste dispositivo. Tente novamente dentro de uma hora.');
            $this->redirect('/checkout');
        }

        $name   = one_line($req->input('name'), 120);
        $email  = strtolower(one_line($req->input('email'), 160));
        $msisdn = MpesaGateway::normalizeMsisdn($req->input('msisdn'));
        $errors = [];
        if (mb_strlen($name, 'UTF-8') < 3) {
            $errors['name'] = 'Indique o seu nome completo.';
        }
        if (!valid_email($email)) {
            $errors['email'] = 'Indique um e-mail válido: é para onde enviamos os bilhetes.';
        }
        if ($total > 0 && $msisdn === null) {
            $errors['msisdn'] = 'Indique um número M-Pesa válido (84 ou 85 + 7 dígitos).';
        }
        if ($req->input('consent') !== '1') {
            $errors['consent'] = 'Tem de aceitar as condições para continuar.';
        }
        if ($errors) {
            $this->view('Checkout::form', ['ev' => $ev, 'lines' => $lines, 'total' => $total, 'title' => 'Finalizar compra', 'errors' => $errors, 'noindex' => true,
                'values' => ['name' => $name, 'email' => $email, 'msisdn' => $req->input('msisdn')]]);
            return;
        }

        $qty = [];
        foreach ($lines as $l) {
            $qty[(int) $l['type']['id']] = $l['qty'];
        }
        list($ok, $order) = Order::create((int) $ev['id'], $qty, ['name' => $name, 'email' => $email, 'msisdn' => (string) $msisdn]);
        if (!$ok) {
            $this->flash('err', $order);
            $this->redirect('/evento/' . $ev['slug']);
        }
        Session::forget('cart');

        if ((float) $order['total'] <= 0) {            // bilhetes gratuitos: emitidos de imediato
            TicketIssuer::settle((int) $order['id'], 'free');
            $this->redirect('/pedido/' . $order['ref'] . '/' . $order['token']);
        }
        $this->redirect('/pagamento/' . $order['ref'] . '/' . $order['token']);
    }
}
