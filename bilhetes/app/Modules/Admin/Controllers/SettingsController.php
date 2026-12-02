<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Mailer;
use App\Core\Request;
use App\Modules\Payments\Services\MpesaGateway;

class SettingsController extends Controller
{
    public function index(Request $req, array $params)
    {
        $checks = [];
        $checks[] = [version_compare(PHP_VERSION, '7.4.0', '>='), 'PHP', 'Versão ' . PHP_VERSION . ' (recomendado 8.1 ou superior)'];
        foreach (['pdo_mysql', 'openssl', 'curl', 'mbstring', 'gd'] as $ext) {
            $checks[] = [extension_loaded($ext), 'Extensão ' . $ext, extension_loaded($ext) ? 'Activa' : ($ext === 'gd' ? 'Opcional' : 'EM FALTA — active no hPanel → Configuração do PHP')];
        }
        $checks[] = [is_writable(BL_ROOT . '/uploads'), 'Pasta uploads', is_writable(BL_ROOT . '/uploads') ? 'Com permissão de escrita' : 'Sem permissão de escrita (imagens de capa)'];
        $checks[] = [is_writable(BL_ROOT . '/storage'), 'Pasta storage', is_writable(BL_ROOT . '/storage') ? 'Com permissão de escrita (registo de erros)' : 'Sem permissão de escrita'];
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $checks[] = [$https, 'HTTPS', $https ? 'Ligação segura activa' : 'Active o HTTPS (necessário para o M-Pesa e para a sessão)'];

        $mp = ['configured' => MpesaGateway::configured(), 'tokenOk' => false, 'tokenMsg' => ''];
        if ($mp['configured']) {
            try {
                MpesaGateway::token();
                $mp['tokenOk'] = true;
            } catch (\Throwable $e) {
                $mp['tokenMsg'] = $e->getMessage();
            }
        }
        $this->view('Admin::settings', [
            'checks' => $checks, 'mp' => $mp, 'endpoint' => MpesaGateway::endpoint(),
            'callback' => abs_url('/pagamento/callback/' . cfg('mpesa.callback_secret')),
            'users' => Db::all('SELECT id, name, email, role, active, last_login_at FROM bl_admins ORDER BY id'),
            'title' => 'Definições', 'active' => 'settings',
        ], 'layouts/admin');
    }

    public function password(Request $req, array $params)
    {
        $u    = Auth::user();
        $cur  = isset($req->body['current']) && is_string($req->body['current']) ? $req->body['current'] : '';
        $new  = isset($req->body['new']) && is_string($req->body['new']) ? $req->body['new'] : '';
        $new2 = isset($req->body['new2']) && is_string($req->body['new2']) ? $req->body['new2'] : '';
        $hash = Db::value('SELECT password_hash FROM bl_admins WHERE id = ?', [(int) $u['id']]);
        if (!$hash || !password_verify($cur, $hash)) {
            $this->flash('err', 'A palavra-passe actual está incorrecta.');
        } elseif ($new !== $new2) {
            $this->flash('err', 'As palavras-passe novas não coincidem.');
        } elseif (Auth::passwordProblem($new) !== '') {
            $this->flash('err', Auth::passwordProblem($new));
        } else {
            Db::exec('UPDATE bl_admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), (int) $u['id']]);
            $this->flash('ok', 'Palavra-passe alterada.');
        }
        $this->redirect('/admin/definicoes');
    }

    public function addUser(Request $req, array $params)
    {
        $email = strtolower(one_line($req->input('email'), 160));
        $name  = one_line($req->input('name'), 100);
        $role  = $req->input('role') === 'admin' ? 'admin' : 'portaria';
        $pw    = isset($req->body['password']) && is_string($req->body['password']) ? $req->body['password'] : '';
        if (!valid_email($email)) {
            $this->flash('err', 'Indique um e-mail válido.');
        } elseif (Auth::passwordProblem($pw) !== '') {
            $this->flash('err', Auth::passwordProblem($pw));
        } elseif ((int) Db::value('SELECT COUNT(*) FROM bl_admins WHERE email = ?', [$email]) > 0) {
            $this->flash('err', 'Já existe um utilizador com este e-mail.');
        } else {
            $id = Auth::upsert($email, $name, $pw, $role);
            Audit::log('user_create', 'user', $id, $email . ' (' . $role . ')');
            $this->flash('ok', 'Utilizador criado. Entregue-lhe o e-mail e a palavra-passe em mão.');
        }
        $this->redirect('/admin/definicoes');
    }

    public function toggleUser(Request $req, array $params)
    {
        $id = (int) $params['id'];
        $me = Auth::user();
        if ($id === (int) $me['id']) {
            $this->flash('err', 'Não pode desactivar a sua própria conta.');
        } else {
            Db::exec('UPDATE bl_admins SET active = 1 - active WHERE id = ?', [$id]);
            Audit::log('user_toggle', 'user', $id);
            $this->flash('ok', 'Estado do utilizador actualizado.');
        }
        $this->redirect('/admin/definicoes');
    }

    public function testMail(Request $req, array $params)
    {
        $u = Auth::user();
        $r = Mailer::send($u['email'], $u['name'], 'Teste de e-mail · Bilhetes TAX TALK', '<p>Se está a ler isto, o envio de e-mail da bilheteira funciona.</p>', "Se está a ler isto, o envio de e-mail da bilheteira funciona.\n");
        $this->flash($r[0] ? 'ok' : 'err', $r[0] ? 'E-mail de teste enviado para ' . $u['email'] . '.' : 'Falha no envio: ' . $r[1]);
        $this->redirect('/admin/definicoes');
    }

    /** Testa apenas a ligação de rede ao servidor da M-Pesa (não faz nenhuma cobrança). */
    public function testMpesa(Request $req, array $params)
    {
        $host  = trim((string) cfg('mpesa.host'));
        $port  = (int) cfg('mpesa.port', 18352);
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $errstr, 8);
        if ($fp) {
            fclose($fp);
            $this->flash('ok', 'Ligação de rede a ' . $host . ':' . $port . ' estabelecida. (Isto não testa as chaves nem faz cobranças.)');
        } else {
            $this->flash('err', 'Não foi possível ligar a ' . $host . ':' . $port . ' (' . $errstr . '). O alojamento pode estar a bloquear a porta de saída ou o IP do servidor precisa de ser autorizado pela M-Pesa.');
        }
        $this->redirect('/admin/definicoes');
    }
}
