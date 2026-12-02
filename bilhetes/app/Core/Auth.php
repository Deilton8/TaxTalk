<?php
namespace App\Core;

/** Autenticação do painel. Papéis: "admin" (tudo) e "portaria" (só validação de entradas). */
class Auth
{
    private static $user = false;

    public static function user()
    {
        if (self::$user !== false) {
            return self::$user;
        }
        self::$user = null;
        if (empty($_SESSION['admin_id'])) {
            return null;
        }
        $last = (int) (isset($_SESSION['admin_last']) ? $_SESSION['admin_last'] : 0);
        if ($last > 0 && time() - $last > 7200) {   // 2 horas sem actividade
            unset($_SESSION['admin_id'], $_SESSION['admin_last']);
            return null;
        }
        $row = Db::one('SELECT id, name, email, role FROM bl_admins WHERE id = ? AND active = 1', [(int) $_SESSION['admin_id']]);
        if (!$row) {
            unset($_SESSION['admin_id'], $_SESSION['admin_last']);
            return null;
        }
        $_SESSION['admin_last'] = time();
        self::$user = $row;
        return $row;
    }

    /** $role: "admin" (só administradores) ou "staff" (administradores e portaria). */
    public static function can($role)
    {
        $u = self::user();
        if ($u === null) {
            return false;
        }
        return $role === 'staff' ? in_array($u['role'], ['admin', 'portaria'], true) : $u['role'] === 'admin';
    }

    public static function guard($role, Request $req)
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        if (self::user() === null) {
            if ($req->isJson()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'A sessão expirou. Inicie sessão novamente.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: ' . url('/admin/login'));
            exit;
        }
        if (!self::can($role)) {
            http_response_code(403);
            if ($req->isJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Sem permissão.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            View::render('errors/error', ['code' => 403, 'message' => 'Não tem permissão para aceder a esta área.']);
            exit;
        }
    }

    /** Devolve [bool, erro]. */
    public static function attempt($email, $password)
    {
        $email = strtolower(one_line($email, 160));
        $ipKey = 'bl-login-ip:' . client_ip();
        $emKey = 'bl-login-em:' . $email;
        if (Throttle::hits($ipKey, 900) >= 10 || Throttle::hits($emKey, 900) >= 6) {
            return [false, 'Demasiadas tentativas. Aguarde 15 minutos e tente novamente.'];
        }
        $row  = Db::one('SELECT * FROM bl_admins WHERE email = ? AND active = 1', [$email]);
        $hash = $row ? $row['password_hash'] : '$2y$10$abcdefghijklmnopqrstuvabcdefghijklmnopqrstuvwxyzABCDE';
        $ok   = password_verify((string) $password, $hash) && $row;
        if (!$ok) {
            Throttle::hit($ipKey, 900);
            Throttle::hit($emKey, 900);
            Log::write('login falhado: ' . $email . ' (' . client_ip() . ')');
            return [false, 'E-mail ou palavra-passe incorrectos.'];
        }
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            Db::exec('UPDATE bl_admins SET password_hash = ? WHERE id = ?', [password_hash((string) $password, PASSWORD_DEFAULT), (int) $row['id']]);
        }
        Session::regenerate();
        $_SESSION['admin_id']   = (int) $row['id'];
        $_SESSION['admin_last'] = time();
        $_SESSION['_csrf']      = bin2hex(random_bytes(24));
        Throttle::reset($emKey);
        Db::exec('UPDATE bl_admins SET last_login_at = ? WHERE id = ?', [utc_now(), (int) $row['id']]);
        self::$user = false;
        return [true, ''];
    }

    public static function logout()
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_last']);
        self::$user = false;
        Session::regenerate();
    }

    public static function passwordProblem($password)
    {
        $password = (string) $password;
        if (mb_strlen($password, 'UTF-8') < 10) {
            return 'A palavra-passe deve ter pelo menos 10 caracteres.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Use letras e números na palavra-passe.';
        }
        return '';
    }

    /** Cria o administrador ou, se o e-mail já existir, repõe a palavra-passe. */
    public static function upsert($email, $name, $password, $role = 'admin')
    {
        $email = strtolower(one_line($email, 160));
        $hash  = password_hash((string) $password, PASSWORD_DEFAULT);
        $id    = Db::value('SELECT id FROM bl_admins WHERE email = ?', [$email]);
        if ($id) {
            Db::exec('UPDATE bl_admins SET password_hash = ?, active = 1, name = CASE WHEN ? <> \'\' THEN ? ELSE name END WHERE id = ?', [$hash, $name, $name, (int) $id]);
            return (int) $id;
        }
        return Db::insert('INSERT INTO bl_admins (name, email, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
            [one_line($name, 100), $email, $hash, in_array($role, ['admin', 'portaria'], true) ? $role : 'admin', utc_now()]);
    }
}
