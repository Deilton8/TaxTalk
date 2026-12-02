<?php
namespace App\Modules\Admin\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Throttle;

class AuthController extends Controller
{
    public function loginForm(Request $req, array $params)
    {
        if (Auth::user() !== null) {
            $this->redirect('/admin');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM bl_admins') === 0) {
            $this->redirect('/admin/setup');
        }
        $this->view('Admin::login', ['title' => 'Entrar'], 'layouts/plain');
    }

    public function login(Request $req, array $params)
    {
        list($ok, $msg) = Auth::attempt($req->input('email'), isset($req->body['password']) && is_string($req->body['password']) ? $req->body['password'] : '');
        if ($ok) {
            $this->redirect('/admin');
        }
        $this->flash('err', $msg);
        $this->redirect('/admin/login');
    }

    public function logout(Request $req, array $params)
    {
        Auth::logout();
        $this->redirect('/admin/login');
    }

    public function setupForm(Request $req, array $params)
    {
        $first = (int) Db::value('SELECT COUNT(*) FROM bl_admins') === 0;
        $this->view('Admin::setup', ['title' => $first ? 'Instalação' : 'Repor acesso', 'first' => $first], 'layouts/plain');
    }

    /** Cria o administrador (1.ª instalação) ou repõe a palavra-passe, com a chave de instalação (config.php → setup_key). */
    public function setup(Request $req, array $params)
    {
        if (Throttle::limited('bl-setup:' . client_ip(), 8, 900)) {
            $this->flash('err', 'Demasiadas tentativas. Aguarde 15 minutos.');
            $this->redirect('/admin/setup');
        }
        $key  = $req->input('setup_key');
        $mail = strtolower(one_line($req->input('email'), 160));
        $name = one_line($req->input('name'), 100);
        $pw   = isset($req->body['password']) && is_string($req->body['password']) ? $req->body['password'] : '';
        $pw2  = isset($req->body['password2']) && is_string($req->body['password2']) ? $req->body['password2'] : '';
        if (!hash_equals((string) cfg('setup_key'), $key)) {
            $this->flash('err', 'Chave de instalação incorrecta (está em bilhetes/config.php).');
        } elseif (!valid_email($mail)) {
            $this->flash('err', 'Indique um e-mail válido.');
        } elseif ($pw !== $pw2) {
            $this->flash('err', 'As palavras-passe não coincidem.');
        } elseif (Auth::passwordProblem($pw) !== '') {
            $this->flash('err', Auth::passwordProblem($pw));
        } else {
            Auth::upsert($mail, $name, $pw, 'admin');
            $this->flash('ok', 'Acesso criado. Já pode iniciar sessão.');
            $this->redirect('/admin/login');
        }
        $this->redirect('/admin/setup');
    }
}
