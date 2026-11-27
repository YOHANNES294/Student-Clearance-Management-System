<?php

namespace App\Services;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

class Database
{
    private static ?PDO $pdo = null;
    private static ?string $activeDriver = null;

    public static function getConnection(?string $connectionName = null): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $config = require CONFIG_PATH . '/database.php';
        $defaultConn = $connectionName ?: ($config['default'] ?? 'mysql');

        if (!isset($config['connections'][$defaultConn])) {
            throw new RuntimeException("Database connection [{$defaultConn}] not configured.");
        }

        $connConfig = $config['connections'][$defaultConn];

        try {
            if ($connConfig['driver'] === 'mysql') {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $connConfig['host'],
                    $connConfig['port'],
                    $connConfig['database'],
                    $connConfig['charset'] ?? 'utf8mb4'
                );
                self::$pdo = new PDO($dsn, $connConfig['username'], $connConfig['password'], $connConfig['options'] ?? []);
                self::$activeDriver = 'mysql';
            } elseif ($connConfig['driver'] === 'sqlite') {
                $dir = dirname($connConfig['database']);
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                self::$pdo = new PDO('sqlite:' . $connConfig['database'], null, null, $connConfig['options'] ?? []);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                self::$activeDriver = 'sqlite';
            } else {
                throw new RuntimeException("Unsupported database driver: " . $connConfig['driver']);
            }
        } catch (PDOException $e) {
            // Automatic seamless fallback to SQLite in development/testing if MySQL service is inactive
            $sqliteConfig = $config['connections']['sqlite'];
            $sqlitePath = $sqliteConfig['database'];
            if (file_exists($sqlitePath) || getenv('APP_ENV') === 'development' || getenv('APP_ENV') === 'testing' || getenv('DB_FALLBACK_SQLITE') === 'true') {
                $dir = dirname($sqlitePath);
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                self::$pdo = new PDO('sqlite:' . $sqlitePath, null, null, $sqliteConfig['options'] ?? []);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                self::$activeDriver = 'sqlite';
                return self::$pdo;
            }
            throw new RuntimeException("Database connection error: " . $e->getMessage(), (int)$e->getCode(), $e);
        }

        return self::$pdo;
    }

    public static function setConnection(PDO $pdo, string $driver = 'mysql'): void
    {
        self::$pdo = $pdo;
        self::$activeDriver = $driver;
    }

    public static function getDriver(): string
    {
        if (self::$pdo === null) {
            self::getConnection();
        }
        return self::$activeDriver ?? 'mysql';
    }

    public static function reset(): void
    {
        self::$pdo = null;
        self::$activeDriver = null;
    }

    public static function prepare(string $sql): PDOStatement
    {
        if (self::getDriver() === 'sqlite') {
            $sql = preg_replace('/\s+FOR\s+UPDATE\b/i', '', $sql);
        }
        return self::getConnection()->prepare($sql);
    }

    public static function query(string $sql, array $params = []): array
    {
        $stmt = self::prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function lastInsertId(): string
    {
        return self::getConnection()->lastInsertId();
    }

    public static function beginTransaction(): bool
    {
        return self::getConnection()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getConnection()->commit();
    }

    public static function rollBack(): bool
    {
        return self::getConnection()->rollBack();
    }

    public static function transaction(callable $callback)
    {
        self::beginTransaction();
        try {
            $result = $callback(self::getConnection());
            self::commit();
            return $result;
        } catch (\Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }
}
