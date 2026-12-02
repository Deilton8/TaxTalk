<?php
namespace App\Core;

use PDO;
use PDOException;

/** Estrutura da base de dados (tabelas com prefixo bl_). Criada automaticamente no primeiro acesso. */
class Schema
{
    public static function migrate(PDO $db)
    {
        try {
            $v = $db->query("SELECT v FROM bl_meta WHERE k = 'schema'")->fetchColumn();
        } catch (PDOException $e) {
            $v = false;   // a tabela ainda não existe
        }
        if ($v !== false && (int) $v >= 1) {
            return;
        }
        $o = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $statements = [
            'CREATE TABLE IF NOT EXISTS bl_meta (k VARCHAR(40) NOT NULL, v VARCHAR(200) NOT NULL DEFAULT \'\', PRIMARY KEY (k))' . $o,

            'CREATE TABLE IF NOT EXISTS bl_admins (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL DEFAULT \'\',
                email VARCHAR(160) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(12) NOT NULL DEFAULT \'admin\',
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                last_login_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_bl_admin_email (email)
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_events (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(90) NOT NULL,
                title VARCHAR(160) NOT NULL,
                summary VARCHAR(300) NOT NULL DEFAULT \'\',
                description MEDIUMTEXT NOT NULL,
                venue VARCHAR(160) NOT NULL DEFAULT \'\',
                city VARCHAR(80) NOT NULL DEFAULT \'\',
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NULL,
                image VARCHAR(120) NOT NULL DEFAULT \'\',
                status VARCHAR(12) NOT NULL DEFAULT \'draft\',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_bl_event_slug (slug),
                KEY idx_bl_event_status (status, starts_at)
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_ticket_types (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                event_id INT UNSIGNED NOT NULL,
                name VARCHAR(100) NOT NULL,
                description VARCHAR(255) NOT NULL DEFAULT \'\',
                price DECIMAL(10,2) NOT NULL DEFAULT 0,
                capacity INT UNSIGNED NOT NULL DEFAULT 0,
                max_per_order TINYINT UNSIGNED NOT NULL DEFAULT 10,
                sale_start DATETIME NULL,
                sale_end DATETIME NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_bl_tt_event (event_id),
                CONSTRAINT fk_bl_tt_event FOREIGN KEY (event_id) REFERENCES bl_events (id) ON DELETE CASCADE
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_orders (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ref CHAR(10) NOT NULL,
                token CHAR(24) NOT NULL,
                event_id INT UNSIGNED NOT NULL,
                buyer_name VARCHAR(120) NOT NULL,
                buyer_email VARCHAR(160) NOT NULL,
                buyer_phone VARCHAR(30) NOT NULL DEFAULT \'\',
                msisdn VARCHAR(15) NOT NULL DEFAULT \'\',
                total DECIMAL(10,2) NOT NULL DEFAULT 0,
                status VARCHAR(12) NOT NULL DEFAULT \'pending\',
                reserved_until DATETIME NOT NULL,
                paid_at DATETIME NULL,
                paid_via VARCHAR(12) NOT NULL DEFAULT \'\',
                ip_hash VARCHAR(64) NOT NULL DEFAULT \'\',
                emailed_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_bl_order_ref (ref),
                KEY idx_bl_order_status (status, reserved_until),
                KEY idx_bl_order_event (event_id, status),
                KEY idx_bl_order_email (buyer_email),
                CONSTRAINT fk_bl_order_event FOREIGN KEY (event_id) REFERENCES bl_events (id)
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_order_items (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id INT UNSIGNED NOT NULL,
                ticket_type_id INT UNSIGNED NOT NULL,
                qty SMALLINT UNSIGNED NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                PRIMARY KEY (id),
                KEY idx_bl_item_order (order_id),
                KEY idx_bl_item_type (ticket_type_id),
                CONSTRAINT fk_bl_item_order FOREIGN KEY (order_id) REFERENCES bl_orders (id) ON DELETE CASCADE,
                CONSTRAINT fk_bl_item_type FOREIGN KEY (ticket_type_id) REFERENCES bl_ticket_types (id)
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_tickets (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                code CHAR(12) NOT NULL,
                order_id INT UNSIGNED NOT NULL,
                event_id INT UNSIGNED NOT NULL,
                ticket_type_id INT UNSIGNED NOT NULL,
                status VARCHAR(8) NOT NULL DEFAULT \'valid\',
                checked_in_at DATETIME NULL,
                checked_in_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_bl_ticket_code (code),
                KEY idx_bl_ticket_order (order_id),
                KEY idx_bl_ticket_event (event_id, status),
                CONSTRAINT fk_bl_ticket_order FOREIGN KEY (order_id) REFERENCES bl_orders (id) ON DELETE CASCADE
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_payments (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id INT UNSIGNED NOT NULL,
                third_party_ref VARCHAR(20) NOT NULL,
                msisdn VARCHAR(15) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                status VARCHAR(12) NOT NULL DEFAULT \'initiated\',
                conversation_id VARCHAR(80) NOT NULL DEFAULT \'\',
                transaction_id VARCHAR(80) NOT NULL DEFAULT \'\',
                response_code VARCHAR(20) NOT NULL DEFAULT \'\',
                response_desc VARCHAR(255) NOT NULL DEFAULT \'\',
                http_status SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_bl_pay_ref (third_party_ref),
                KEY idx_bl_pay_order (order_id, status),
                CONSTRAINT fk_bl_pay_order FOREIGN KEY (order_id) REFERENCES bl_orders (id) ON DELETE CASCADE
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_audit (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                admin_id INT UNSIGNED NULL,
                act VARCHAR(40) NOT NULL,
                entity VARCHAR(30) NOT NULL DEFAULT \'\',
                entity_id INT UNSIGNED NULL,
                detail VARCHAR(400) NOT NULL DEFAULT \'\',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_bl_audit_entity (entity, entity_id)
            )' . $o,

            'CREATE TABLE IF NOT EXISTS bl_throttle (
                k CHAR(64) NOT NULL,
                hits INT UNSIGNED NOT NULL,
                win_start BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (k)
            )' . $o,
        ];
        foreach ($statements as $sql) {
            $db->exec($sql);
        }
        $db->exec("INSERT IGNORE INTO bl_meta (k, v) VALUES ('schema', '1')");
    }
}
