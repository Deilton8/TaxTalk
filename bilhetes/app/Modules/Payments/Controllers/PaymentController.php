<?php
namespace App\Modules\Payments\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Log;
use App\Core\Request;
use App\Core\Session;
use App\Core\Throttle;
use App\Modules\Checkout\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\MpesaGateway;
use App\Modules\Tickets\Services\TicketIssuer;

class PaymentController extends Controller
{
    private function orderOr404(array $params)
    {
        $order = Order::findByRef($params['ref'], $params['token']);
        if (!$order) {
            $this->notFound('Pedido não encontrado.');
        }
        return $order;
    }

    private function orderUrl(array $order)
    {
        return url('/pedido/' . $order['ref'] . '/' . $order['token']);
    }

    /** Página "a aguardar pagamento": o JavaScript inicia o pedido e acompanha o estado. */
    public function page(Request $req, array $params)
    {
        $order = $this->orderOr404($params);
        Order::releaseExpired();
        $order = Order::findByRef($params['ref'], $params['token']);
        if ($order['status'] === 'paid') {
            $this->redirect('/pedido/' . $order['ref'] . '/' . $order['token']);
        }
        $this->view('Payments::pay', [
            'order'  => $order,
            'items'  => Order::items($order['id']),
            'base'   => url('/pagamento/' . $order['ref'] . '/' . $order['token']),
            'done'   => $this->orderUrl($order),
            'masked' => substr((string) $order['msisdn'], 0, 5) . ' ••• ' . substr((string) $order['msisdn'], -3),
            'title'  => 'Pagamento M-Pesa',
            'noindex' => true,
        ]);
    }

    /** POST …/iniciar — pede o pagamento à M-Pesa e espera pelo resultado (JSON). */
    public function start(Request $req, array $params)
    {
        $order = $this->orderOr404($params);
        Order::releaseExpired();
        $order = Order::findByRef($params['ref'], $params['token']);
        $done  = $this->orderUrl($order);

        if ($order['status'] === 'paid') {
            $this->json(['ok' => true, 'status' => 'paid', 'redirect' => $done]);
        }
        if ($order['status'] === 'review') {
            $this->json(['ok' => false, 'status' => 'review', 'message' => 'Estamos a verificar o seu pagamento. Não pague novamente: receberá os bilhetes por e-mail assim que for confirmado.']);
        }
        if ($order['status'] !== 'pending' || $order['reserved_until'] < utc_now()) {
            $this->json(['ok' => false, 'status' => 'expired', 'message' => 'O tempo de reserva terminou. Volte ao evento e escolha os bilhetes novamente.']);
        }
        if (Throttle::limited('bl-pay-ord:' . $order['id'], 6, 3600) || Throttle::limited('bl-pay-ip:' . client_ip(), 25, 3600)) {
            $this->json(['ok' => false, 'status' => 'failed', 'message' => 'Demasiadas tentativas. Aguarde alguns minutos e tente novamente.'], 429);
        }
        if (Payment::inflight($order['id'])) {
            $this->json(['ok' => true, 'status' => 'processing', 'message' => 'O pagamento está em curso. Confirme no seu telemóvel.']);
        }

        Session::release();                  // não bloquear outros pedidos do mesmo cliente durante a espera
        ignore_user_abort(true);             // se o cliente fechar a página, o resultado é registado na mesma
        @set_time_limit(max(120, (int) cfg('mpesa.timeout', 90) + 30));

        $pay = Payment::create($order['id'], $order['msisdn'], $order['total']);
        $res = MpesaGateway::charge($order['ref'], $order['msisdn'], $order['total'], $pay['third_party_ref']);
        $cls = MpesaGateway::classify($res);

        Payment::update($pay['id'], [
            'status'          => $cls === 'success' ? 'success' : ($cls === 'initiated' ? 'initiated' : ($cls === 'unknown' ? 'unknown' : 'failed')),
            'conversation_id' => mb_substr($res['conversation'], 0, 80, 'UTF-8'),
            'transaction_id'  => mb_substr($res['transaction'], 0, 80, 'UTF-8'),
            'response_code'   => mb_substr($res['code'], 0, 20, 'UTF-8'),
            'response_desc'   => mb_substr($res['desc'] !== '' ? $res['desc'] : ($res['network_error'] !== '' ? $res['network_error'] : $res['config_error']), 0, 255, 'UTF-8'),
            'http_status'     => (int) $res['http'],
        ]);

        if ($cls === 'success') {
            TicketIssuer::settle((int) $order['id'], 'mpesa', (int) $pay['id']);
            $this->json(['ok' => true, 'status' => 'paid', 'redirect' => $done]);
        }
        if ($cls === 'initiated') {
            $this->json(['ok' => true, 'status' => 'processing', 'message' => 'Confirme o pagamento no seu telemóvel introduzindo o PIN M-Pesa.']);
        }
        if ($cls === 'unknown') {
            Db::exec('UPDATE bl_orders SET status = \'review\', updated_at = ? WHERE id = ? AND status = \'pending\'', [utc_now(), (int) $order['id']]);
            $this->json(['ok' => false, 'status' => 'review', 'message' => 'Não conseguimos confirmar o resultado do pagamento. Se o valor foi debitado, receberá os bilhetes por e-mail após a verificação; caso contrário, não foi cobrado nada. Referência: ' . $order['ref']]);
        }
        $this->json(['ok' => false, 'status' => 'failed', 'message' => MpesaGateway::friendly($res)]);
    }

    /** GET …/estado — estado actual (usado pelo JavaScript enquanto espera). */
    public function status(Request $req, array $params)
    {
        $order = $this->orderOr404($params);
        Order::releaseExpired();
        $order = Order::findByRef($params['ref'], $params['token']);
        $last  = Payment::lastForOrder($order['id']);
        $this->json([
            'ok'       => true,
            'status'   => $order['status'],
            'payment'  => $last ? $last['status'] : '',
            'redirect' => $order['status'] === 'paid' ? $this->orderUrl($order) : '',
        ]);
    }

    /**
     * POST /pagamento/callback/{secret} — resultado assíncrono enviado pela M-Pesa.
     * Campos: input_OriginalConversationID, input_ThirdPartyReference, input_TransactionID, input_ResultCode, input_ResultDesc.
     */
    public function callback(Request $req, array $params)
    {
        $secret = (string) cfg('mpesa.callback_secret', '');
        if ($secret === '' || !hash_equals($secret, (string) $params['secret'])) {
            $this->json(['output_ResponseCode' => '1', 'output_ResponseDesc' => 'Forbidden'], 403);
        }
        $ref    = (string) $req->input('input_ThirdPartyReference');
        $convo  = (string) $req->input('input_OriginalConversationID');
        $result = (string) $req->input('input_ResultCode');
        $desc   = (string) $req->input('input_ResultDesc');
        $txn    = (string) $req->input('input_TransactionID');
        Log::write('mpesa callback: ref=' . $ref . ' code=' . $result . ' desc=' . $desc);

        $pay = Payment::byRef($ref);
        $ack = function ($ok) use ($convo, $ref) {
            return ['output_OriginalConversationID' => $convo, 'output_ResponseDesc' => $ok ? 'Resultado aceito com sucesso' : 'Referência desconhecida',
                'output_ResponseCode' => $ok ? '0' : '1', 'output_ThirdPartyConversationID' => $ref];
        };
        if (!$pay) {
            $this->json($ack(false), 404);
        }
        if ($pay['conversation_id'] !== '' && $convo !== '' && !hash_equals($pay['conversation_id'], $convo)) {
            Log::write('mpesa callback: conversation não corresponde para ' . $ref);
            $this->json($ack(false), 400);
        }
        if ($pay['status'] === 'success') {
            $this->json($ack(true));   // já tratado (repetição do callback)
        }
        $success = in_array(strtoupper($result), ['0', 'INS-0'], true);
        Payment::update($pay['id'], [
            'status'          => $success ? 'success' : 'failed',
            'transaction_id'  => mb_substr($txn, 0, 80, 'UTF-8'),
            'response_code'   => mb_substr($result, 0, 20, 'UTF-8'),
            'response_desc'   => mb_substr($desc, 0, 255, 'UTF-8'),
        ]);
        if ($success) {
            TicketIssuer::settle((int) $pay['order_id'], 'mpesa', (int) $pay['id']);
        } else {
            Db::exec('UPDATE bl_orders SET status = \'pending\', updated_at = ? WHERE id = ? AND status = \'review\'', [utc_now(), (int) $pay['order_id']]);
        }
        $this->json($ack(true));
    }
}
