<?php
namespace App\Core;

class Session
{
    private static $started = false;

    public static function start()
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $path = Request::basePath() . '/';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        session_name('ttbilhetes');
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        } else {
            session_set_cookie_params(0, $path . '; samesite=Lax', '', $https, true);
        }
        session_start();
        self::$started = true;
    }

    public static function get($key, $default = null)
    {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }

    public static function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    public static function forget($key)
    {
        unset($_SESSION[$key]);
    }

    public static function flash($type, $message)
    {
        $_SESSION['_flash'][] = ['t' => $type, 'm' => (string) $message];
    }

    public static function pullFlash()
    {
        $f = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : [];
        unset($_SESSION['_flash']);
        return $f;
    }

    public static function regenerate()
    {
        session_regenerate_id(true);
    }

    public static function destroy()
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$started = false;
    }

    public static function release()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}
