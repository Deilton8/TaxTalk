<?php
/** TAX TALK — Newsletter: base de dados (MySQL / MariaDB via PDO) e definições. */
if (!defined('NL_BOOT')) {
    http_response_code(403);
    exit;
}

/** Ligação única à base de dados MySQL/MariaDB; cria as tabelas (prefixo nl_) na primeira utilização. */
function nl_db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('A extensão PDO MySQL (pdo_mysql) não está activa no PHP deste alojamento.');
    }
    $c    = (array) nl_cfg('db', []);
    $host = trim((string) (isset($c['host']) ? $c['host'] : 'localhost'));
    $port = (int) (isset($c['port']) ? $c['port'] : 3306);
    $name = trim((string) (isset($c['name']) ? $c['name'] : ''));
    $user = trim((string) (isset($c['user']) ? $c['user'] : ''));
    $pass = (string) (isset($c['pass']) ? $c['pass'] : '');
    if ($name === '' || $user === '') {
        throw new RuntimeException('Base de dados não configurada: preencha o grupo "db" em api/newsletter/config.php.');
    }
    try {
        $conn = new PDO(
            'mysql:host=' . $host . ';port=' . ($port > 0 ? $port : 3306) . ';dbname=' . $name . ';charset=utf8mb4',
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,   // rowCount() = linhas encontradas (não só alteradas)
            ]
        );
    } catch (PDOException $e) {
        nl_log('ligação MySQL falhou: ' . $e->getMessage());
        throw new RuntimeException('Não foi possível ligar à base de dados MySQL. Verifique o grupo "db" (servidor, nome, utilizador e palavra-passe) em api/newsletter/config.php.');
    }
    $conn->exec("SET time_zone = '+00:00'");   // as datas são sempre guardadas em UTC
    nl_migrate($conn);
    $pdo = $conn;
    return $pdo;
}

/** Cria a estrutura na primeira execução. A versão fica guardada na tabela nl_settings (chave _schema). */
function nl_migrate(PDO $db)
{
    try {
        $v = $db->query("SELECT v FROM nl_settings WHERE k = '_schema'")->fetchColumn();
    } catch (PDOException $e) {
        $v = false;   // a tabela ainda não existe
    }
    if ($v !== false && (int) $v >= 1) {
        return;
    }

    $opts = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $statements = [
        'CREATE TABLE IF NOT EXISTS nl_admins (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            email VARCHAR(160) NOT NULL,
            name VARCHAR(100) NOT NULL DEFAULT \'\',
            password_hash VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            last_login_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_admin_email (email)
        )' . $opts,
        'CREATE TABLE IF NOT EXISTS nl_subscribers (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            email VARCHAR(160) NOT NULL,
            name VARCHAR(120) NOT NULL DEFAULT \'\',
            profile VARCHAR(60) NOT NULL DEFAULT \'\',
            status VARCHAR(20) NOT NULL DEFAULT \'pending\',
            token CHAR(40) NOT NULL,
            source VARCHAR(30) NOT NULL DEFAULT \'website\',
            ip_hash VARCHAR(64) NOT NULL DEFAULT \'\',
            consent_at DATETIME NULL,
            confirm_sent_at DATETIME NULL,
            confirmed_at DATETIME NULL,
            unsubscribed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_sub_email (email),
            UNIQUE KEY uq_sub_token (token),
            KEY idx_sub_status (status)
        )' . $opts,
        'CREATE TABLE IF NOT EXISTS nl_campaigns (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            subject VARCHAR(150) NOT NULL,
            preheader VARCHAR(255) NOT NULL DEFAULT \'\',
            body_html MEDIUMTEXT NOT NULL,
            segment_profile VARCHAR(60) NOT NULL DEFAULT \'\',
            status VARCHAR(20) NOT NULL DEFAULT \'draft\',
            scheduled_at DATETIME NULL,
            started_at DATETIME NULL,
            finished_at DATETIME NULL,
            total INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_camp_status (status)
        )' . $opts,
        'CREATE TABLE IF NOT EXISTS nl_deliveries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            campaign_id INT UNSIGNED NOT NULL,
            subscriber_id INT UNSIGNED NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT \'queued\',
            error VARCHAR(400) NOT NULL DEFAULT \'\',
            claimed_at DATETIME NULL,
            sent_at DATETIME NULL,
            opened_at DATETIME NULL,
            open_count INT UNSIGNED NOT NULL DEFAULT 0,
            clicked_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_delivery (campaign_id, subscriber_id),
            KEY idx_del_campaign (campaign_id, status),
            KEY idx_del_queue (status, id),
            KEY idx_del_sent (sent_at),
            CONSTRAINT fk_del_campaign FOREIGN KEY (campaign_id) REFERENCES nl_campaigns (id) ON DELETE CASCADE,
            CONSTRAINT fk_del_subscriber FOREIGN KEY (subscriber_id) REFERENCES nl_subscribers (id) ON DELETE CASCADE
        )' . $opts,
        'CREATE TABLE IF NOT EXISTS nl_clicks (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            delivery_id INT UNSIGNED NOT NULL,
            campaign_id INT UNSIGNED NOT NULL,
            url VARCHAR(1000) NOT NULL,
            clicked_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_clicks_campaign (campaign_id),
            CONSTRAINT fk_click_delivery FOREIGN KEY (delivery_id) REFERENCES nl_deliveries (id) ON DELETE CASCADE
        )' . $opts,
        'CREATE TABLE IF NOT EXISTS nl_settings (
            k VARCHAR(64) NOT NULL,
            v VARCHAR(1000) NOT NULL DEFAULT \'\',
            PRIMARY KEY (k)
        )' . $opts,
        'CREATE TABLE IF NOT EXISTS nl_throttle (
            k CHAR(64) NOT NULL,
            hits INT UNSIGNED NOT NULL,
            win_start BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (k)
        )' . $opts,
    ];
    foreach ($statements as $sql) {
        $db->exec($sql);
    }
    $db->exec("INSERT IGNORE INTO nl_settings (k, v) VALUES ('_schema', '1')");
}

// ---------- Definições (guardadas na base; têm prioridade sobre o config.php) ----------

function nl_settings_all($reload = false)
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = [];
        foreach (nl_db()->query('SELECT k, v FROM nl_settings') as $row) {
            $cache[$row['k']] = $row['v'];
        }
    }
    return $cache;
}

function nl_setting($key, $default = '')
{
    $all = nl_settings_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function nl_setting_set($key, $value)
{
    nl_db()->prepare('REPLACE INTO nl_settings (k, v) VALUES (?, ?)')->execute([(string) $key, (string) $value]);
    nl_settings_all(true);
}

function nl_from_email()
{
    $v = trim((string) nl_setting('from_email', ''));
    return $v !== '' ? $v : (string) nl_cfg('mail.from_email');
}

function nl_from_name()
{
    $v = trim((string) nl_setting('from_name', ''));
    return $v !== '' ? $v : (string) nl_cfg('mail.from_name', 'TAX TALK');
}

function nl_reply_to()
{
    $v = trim((string) nl_setting('reply_to', ''));
    return $v !== '' ? $v : (string) nl_cfg('mail.reply_to', '');
}

function nl_footer_text()
{
    $v = trim((string) nl_setting('footer_text', ''));
    return $v !== '' ? $v : 'TAX TALK · Maputo, Moçambique';
}

function nl_tracking_enabled()
{
    $v = nl_setting('tracking', '');
    if ($v === '') {
        return (bool) nl_cfg('tracking', true);
    }
    return $v === '1';
}

function nl_batch_size()
{
    $v = (int) nl_setting('batch_size', 0);
    return $v > 0 ? $v : max(1, (int) nl_cfg('send.batch_size', 20));
}

function nl_per_hour()
{
    $v = nl_setting('per_hour', '');
    return $v === '' ? (int) nl_cfg('send.per_hour', 200) : (int) $v;
}
