<?php
/** TAX TALK — Newsletter: autenticação do painel (sessões, CSRF, limite de tentativas). */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

function nl_session_start()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = nl_is_https();
    $path   = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/painel/x.php'))), '/') . '/';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('ttnlsid');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $path,
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    } else {
        session_set_cookie_params(0, $path . '; samesite=Strict', '', $secure, true);
    }
    session_start();
}

/** Administrador com sessão iniciada (ou null). A sessão expira após 2 horas sem actividade. */
function nl_admin_current()
{
    nl_session_start();
    if (empty($_SESSION['nl_admin_id'])) {
        return null;
    }
    $last = (int) (isset($_SESSION['nl_last']) ? $_SESSION['nl_last'] : 0);
    if ($last > 0 && time() - $last > 7200) {
        nl_admin_logout();
        return null;
    }
    $st = nl_db()->prepare('SELECT id, email, name FROM nl_admins WHERE id = ?');
    $st->execute([(int) $_SESSION['nl_admin_id']]);
    $row = $st->fetch();
    if (!$row) {
        nl_admin_logout();
        return null;
    }
    $_SESSION['nl_last'] = time();
    return $row;
}

/** Obriga a ter sessão iniciada. Em pedidos AJAX ($json = true) devolve 401 em vez de redireccionar. */
function nl_admin_require($json = false)
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $admin = nl_admin_current();
    if ($admin === null) {
        if ($json) {
            nl_json(401, ['ok' => false, 'error' => 'A sessão expirou. Volte a iniciar sessão.']);
        }
        header('Location: login.php');
        exit;
    }
    return $admin;
}

function nl_admin_logout()
{
    nl_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/** Valida as credenciais e inicia a sessão. Devolve [bool, erro]. */
function nl_admin_login($email, $password)
{
    $email = strtolower(nl_one_line($email, 160));
    $ipKey = 'login-ip:' . nl_ip();
    $emKey = 'login-em:' . $email;

    if (nl_throttle_hits($ipKey, 900) >= 10 || nl_throttle_hits($emKey, 900) >= 6) {
        return [false, 'Demasiadas tentativas. Aguarde 15 minutos e tente novamente.'];
    }

    $st = nl_db()->prepare('SELECT * FROM nl_admins WHERE email = ?');
    $st->execute([$email]);
    $row = $st->fetch();

    $hash = $row ? $row['password_hash'] : '$2y$10$abcdefghijklmnopqrstuvabcdefghijklmnopqrstuvwxyzABCDE';
    $ok   = password_verify((string) $password, $hash) && $row;
    if (!$ok) {
        nl_throttle_hit($ipKey, 900);
        nl_throttle_hit($emKey, 900);
        nl_log('login falhado: ' . $email . ' (' . nl_ip() . ')');
        return [false, 'E-mail ou palavra-passe incorrectos.'];
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        nl_db()->prepare('UPDATE nl_admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash((string) $password, PASSWORD_DEFAULT), (int) $row['id']]);
    }
    nl_session_start();
    session_regenerate_id(true);
    $_SESSION['nl_admin_id'] = (int) $row['id'];
    $_SESSION['nl_last']     = time();
    $_SESSION['nl_csrf']     = bin2hex(random_bytes(24));
    nl_throttle_reset($emKey);
    nl_db()->prepare('UPDATE nl_admins SET last_login_at = ? WHERE id = ?')->execute([nl_now(), (int) $row['id']]);
    return [true, ''];
}

// ---------- CSRF ----------

function nl_csrf_token()
{
    nl_session_start();
    if (empty($_SESSION['nl_csrf'])) {
        $_SESSION['nl_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['nl_csrf'];
}

function nl_csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . h(nl_csrf_token()) . '">';
}

/** Termina o pedido se o token CSRF não corresponder (aceita campo "_csrf" ou cabeçalho X-CSRF-Token). */
function nl_csrf_check($json = false)
{
    $sent = isset($_POST['_csrf']) ? (string) $_POST['_csrf'] : (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sent === '' || !hash_equals(nl_csrf_token(), $sent)) {
        if ($json) {
            nl_json(400, ['ok' => false, 'error' => 'Pedido inválido ou expirado. Actualize a página.']);
        }
        http_response_code(400);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Pedido inválido ou expirado. Volte atrás, actualize a página e tente novamente.');
    }
}

// ---------- Contas de administrador ----------

function nl_admin_count()
{
    return (int) nl_db()->query('SELECT COUNT(*) FROM nl_admins')->fetchColumn();
}

/** Palavra-passe aceitável? Devolve '' se sim, ou a mensagem de erro. */
function nl_password_problem($password)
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
function nl_admin_upsert($email, $name, $password)
{
    $email = strtolower(nl_one_line($email, 160));
    $name  = nl_one_line($name, 100);
    $db    = nl_db();
    $hash  = password_hash((string) $password, PASSWORD_DEFAULT);

    $st = $db->prepare('SELECT id FROM nl_admins WHERE email = ?');
    $st->execute([$email]);
    $id = $st->fetchColumn();
    if ($id) {
        $db->prepare('UPDATE nl_admins SET password_hash = ?, name = CASE WHEN ? <> \'\' THEN ? ELSE name END WHERE id = ?')
            ->execute([$hash, $name, $name, (int) $id]);
        return (int) $id;
    }
    $db->prepare('INSERT INTO nl_admins (email, name, password_hash, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$email, $name, $hash, nl_now()]);
    return (int) $db->lastInsertId();
}

/** Altera a palavra-passe do próprio administrador. Devolve [bool, erro]. */
function nl_admin_change_password($id, $current, $new)
{
    $st = nl_db()->prepare('SELECT password_hash FROM nl_admins WHERE id = ?');
    $st->execute([(int) $id]);
    $hash = $st->fetchColumn();
    if (!$hash || !password_verify((string) $current, $hash)) {
        return [false, 'A palavra-passe actual está incorrecta.'];
    }
    $problem = nl_password_problem($new);
    if ($problem !== '') {
        return [false, $problem];
    }
    nl_db()->prepare('UPDATE nl_admins SET password_hash = ? WHERE id = ?')
        ->execute([password_hash((string) $new, PASSWORD_DEFAULT), (int) $id]);
    return [true, ''];
}
