<?php
namespace App\Core;

use PDO;
use PDOException;

class Db
{
    private static $pdo = null;

    public static function pdo()
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
            throw new \RuntimeException('A extensão PDO MySQL (pdo_mysql) não está activa no PHP deste alojamento.');
        }
        $c    = (array) cfg('db', []);
        $name = trim((string) (isset($c['name']) ? $c['name'] : ''));
        $user = trim((string) (isset($c['user']) ? $c['user'] : ''));
        if ($name === '' || $user === '') {
            throw new \RuntimeException('Base de dados não configurada: preencha o grupo "db" em bilhetes/config.php.');
        }
        $host = trim((string) (isset($c['host']) ? $c['host'] : 'localhost'));
        $port = (int) (isset($c['port']) ? $c['port'] : 3306);
        try {
            $pdo = new PDO(
                'mysql:host=' . $host . ';port=' . ($port > 0 ? $port : 3306) . ';dbname=' . $name . ';charset=utf8mb4',
                $user,
                (string) (isset($c['pass']) ? $c['pass'] : ''),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_FOUND_ROWS   => true,
                ]
            );
        } catch (PDOException $e) {
            Log::write('ligação MySQL falhou: ' . $e->getMessage());
            throw new \RuntimeException('Não foi possível ligar à base de dados MySQL. Verifique o grupo "db" (servidor, nome, utilizador e palavra-passe) em bilhetes/config.php.');
        }
        $pdo->exec("SET time_zone = '+00:00'");
        Schema::migrate($pdo);
        self::$pdo = $pdo;
        return $pdo;
    }

    public static function all($sql, array $params = [])
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function one($sql, array $params = [])
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row ? $row : null;
    }

    public static function value($sql, array $params = [])
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    /** Executa e devolve o número de linhas afectadas/encontradas. */
    public static function exec($sql, array $params = [])
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public static function insert($sql, array $params = [])
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return (int) self::pdo()->lastInsertId();
    }

    public static function begin()
    {
        self::pdo()->beginTransaction();
    }

    public static function commit()
    {
        self::pdo()->commit();
    }

    public static function rollback()
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->rollBack();
        }
    }
}
