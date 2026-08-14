<?php
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) return self::$pdo;
        $cfg = app_config()['db'] ?? [];
        $driver = $cfg['driver'] ?? 'mysql';
        if ($driver !== 'mysql') {
            throw new RuntimeException('This production backend currently requires MySQL/MariaDB PDO support.');
        }
        $host = $cfg['host'] ?? 'localhost';
        $port = (int)($cfg['port'] ?? 3306);
        $db = $cfg['database'] ?? '';
        $charset = $cfg['charset'] ?? 'utf8mb4';
        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
        self::$pdo = new PDO($dsn, (string)($cfg['username'] ?? ''), (string)($cfg['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return self::$pdo;
    }

    public static function tableExists(string $table): bool
    {
        try {
            $stmt = self::connection()->prepare('SHOW TABLES LIKE ?');
            $stmt->execute([$table]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable) { return false; }
    }
}
