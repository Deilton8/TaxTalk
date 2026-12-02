<?php
namespace App\Modules\Payments\Services;

use App\Core\Log;

/**
 * Cliente da API M-Pesa (Vodacom Moçambique) — C2B de estágio único (portal developer.mpesa.vm.co.mz).
 *
 * Autenticação: o cabeçalho "Authorization: Bearer <token>", em que <token> é a Chave API cifrada com a
 * Chave Pública (RSA, PKCS#1 v1.5) e codificada em base64.
 */
class MpesaGateway
{
    public static function configured()
    {
        return trim((string) cfg('mpesa.api_key', '')) !== '' && trim((string) cfg('mpesa.public_key', '')) !== '';
    }

    /** "84 123 4567", "+258841234567"... -> "258841234567"; null se não for um número Vodacom válido. */
    public static function normalizeMsisdn($input)
    {
        $d = preg_replace('/\D+/', '', (string) $input);
        if (strlen($d) === 9) {
            $d = '258' . $d;
        }
        return preg_match('/^258(84|85)\d{7}$/', (string) $d) ? $d : null;
    }

    /** "150.00" -> "150"; "150.50" -> "150.50" */
    public static function amount($v)
    {
        $s = number_format((float) $v, 2, '.', '');
        return substr($s, -3) === '.00' ? substr($s, 0, -3) : $s;
    }

    private static function publicKeyPem()
    {
        $k = trim((string) cfg('mpesa.public_key', ''));
        if (strpos($k, 'BEGIN') !== false) {
            return $k;
        }
        $k = preg_replace('/\s+/', '', $k);
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split((string) $k, 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /** Token de autorização (Chave API cifrada com a Chave Pública). */
    public static function token()
    {
        $key = @openssl_pkey_get_public(self::publicKeyPem());
        if (!$key) {
            throw new \RuntimeException('A Chave Pública M-Pesa é inválida (config.php → mpesa.public_key).');
        }
        $enc = '';
        if (!openssl_public_encrypt((string) cfg('mpesa.api_key'), $enc, $key, OPENSSL_PKCS1_PADDING)) {
            throw new \RuntimeException('Não foi possível cifrar a Chave API com a Chave Pública.');
        }
        return base64_encode($enc);
    }

    public static function endpoint()
    {
        return 'https://' . trim((string) cfg('mpesa.host')) . ':' . (int) cfg('mpesa.port', 18352) . '/' . ltrim((string) cfg('mpesa.path'), '/');
    }

    /**
     * Pede o pagamento ao cliente (USSD push) e espera pelo resultado.
     * Devolve: http, code (INS-x), desc, conversation, transaction, network_errno, network_error, config_error.
     */
    public static function charge($transactionRef, $msisdn, $amount, $thirdPartyRef)
    {
        $res = ['http' => 0, 'code' => '', 'desc' => '', 'conversation' => '', 'transaction' => '', 'network_errno' => 0, 'network_error' => '', 'config_error' => ''];
        if (!self::configured()) {
            $res['config_error'] = 'M-Pesa não configurado (Chave API / Chave Pública em falta).';
            return $res;
        }
        try {
            $token = self::token();
        } catch (\Throwable $e) {
            Log::write('mpesa token: ' . $e->getMessage());
            $res['config_error'] = $e->getMessage();
            return $res;
        }
        $body = json_encode([
            'input_TransactionReference' => (string) $transactionRef,
            'input_CustomerMSISDN'       => (string) $msisdn,
            'input_Amount'               => self::amount($amount),
            'input_ThirdPartyReference'  => (string) $thirdPartyRef,
            'input_ServiceProviderCode'  => (string) cfg('mpesa.service_provider_code'),
        ]);
        $verify = (bool) cfg('mpesa.verify_ssl', true);
        $ch = curl_init(self::endpoint());
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token,
                'Origin: ' . (string) cfg('mpesa.origin', 'developer.mpesa.vm.co.mz'),
            ],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => max(30, (int) cfg('mpesa.timeout', 90)),
            CURLOPT_SSL_VERIFYPEER => $verify,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $res['network_errno'] = curl_errno($ch);
            $res['network_error'] = curl_error($ch);
            $res['http']          = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            Log::write('mpesa rede: ref=' . $thirdPartyRef . ' errno=' . $res['network_errno'] . ' ' . $res['network_error']);
            return $res;
        }
        $res['http'] = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $j = json_decode((string) $raw, true);
        if (is_array($j)) {
            $res['code']         = isset($j['output_ResponseCode']) ? (string) $j['output_ResponseCode'] : '';
            $res['desc']         = isset($j['output_ResponseDesc']) ? (string) $j['output_ResponseDesc'] : '';
            $res['conversation'] = isset($j['output_ConversationID']) ? (string) $j['output_ConversationID'] : '';
            $res['transaction']  = isset($j['output_TransactionID']) ? (string) $j['output_TransactionID'] : '';
        }
        Log::write('mpesa: ref=' . $thirdPartyRef . ' http=' . $res['http'] . ' code=' . $res['code'] . ' desc=' . $res['desc']);
        return $res;
    }

    /**
     * success | initiated (modo async: aceite, aguarda callback) | failed (definitivo) | unknown (estado incerto).
     */
    public static function classify(array $res)
    {
        if ($res['config_error'] !== '') {
            return 'failed';
        }
        if ($res['network_error'] !== '' || ($res['http'] === 0 && $res['code'] === '')) {
            // falhas ao ligar / TLS: o pedido nunca chegou à M-Pesa -> falhou. Timeouts e cortes: estado incerto.
            return in_array((int) $res['network_errno'], [6, 7, 35, 51, 58, 59, 60, 64, 66, 77, 83], true) ? 'failed' : 'unknown';
        }
        $code = $res['code'];
        if ($code === 'INS-0' && in_array($res['http'], [200, 201], true)) {
            return (string) cfg('mpesa.mode', 'sync') === 'async' ? 'initiated' : 'success';
        }
        if ($code === '') {
            return $res['http'] >= 500 ? 'unknown' : 'failed';
        }
        return in_array($code, ['INS-1', 'INS-10', 'INS-23'], true) ? 'unknown' : 'failed';
    }

    /** Mensagem para o cliente (português), conforme o código de resposta. */
    public static function friendly(array $res)
    {
        if ($res['config_error'] !== '') {
            return 'O pagamento M-Pesa ainda não está disponível neste momento. Tente mais tarde.';
        }
        if ($res['network_error'] !== '') {
            return 'Não foi possível contactar o M-Pesa. Tente novamente dentro de instantes.';
        }
        $m = [
            'INS-5'    => 'O pagamento foi cancelado no seu telemóvel.',
            'INS-6'    => 'O pagamento falhou. Verifique o seu PIN e tente novamente.',
            'INS-9'    => 'O tempo para introduzir o PIN esgotou-se. Pode tentar novamente.',
            'INS-13'   => 'Há um problema na configuração do pagamento. Contacte-nos.',
            'INS-15'   => 'O valor do pagamento é inválido.',
            'INS-16'   => 'O M-Pesa está sobrecarregado. Tente novamente dentro de instantes.',
            'INS-993'  => 'Não foi possível processar o pagamento com este número.',
            'INS-995'  => 'A sua conta M-Pesa apresenta um problema. Contacte a Vodacom.',
            'INS-996'  => 'A sua conta M-Pesa não está activa.',
            'INS-2006' => 'Saldo insuficiente na sua conta M-Pesa.',
            'INS-2051' => 'O número M-Pesa indicado é inválido.',
            'INS-2' => 'Há um problema técnico com o pagamento. Contacte-nos.',
            'INS-4' => 'Há um problema técnico com o pagamento. Contacte-nos.',
            'INS-25' => 'Há um problema técnico com o pagamento. Contacte-nos.',
            'INS-26' => 'Há um problema técnico com o pagamento. Contacte-nos.',
            'INS-2001' => 'Há um problema técnico com o pagamento. Contacte-nos.',
        ];
        if (isset($m[$res['code']])) {
            return $m[$res['code']];
        }
        return 'Não foi possível concluir o pagamento' . ($res['code'] !== '' ? ' (código ' . $res['code'] . ')' : '') . '. Tente novamente.';
    }
}
