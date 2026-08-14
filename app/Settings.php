<?php
final class Settings
{
    private static ?array $cache = null;
    public static function all(): array {
        if (self::$cache !== null) return self::$cache;
        $rows = Database::connection()->query('SELECT setting_key, setting_value, field_type FROM settings ORDER BY group_name, sort_order, setting_key')->fetchAll();
        self::$cache = [];
        foreach ($rows as $row) self::$cache[$row['setting_key']] = $row['setting_value'];
        return self::$cache;
    }
    public static function get(string $key, string $default = ''): string { $all=self::all(); return array_key_exists($key,$all) ? (string)$all[$key] : $default; }
    public static function bool(string $key, bool $default=false): bool { $v=self::get($key,$default?'1':'0'); return in_array(strtolower($v),['1','true','yes','on'],true); }
    public static function set(string $key, string $value): void {
        $stmt=Database::connection()->prepare('UPDATE settings SET setting_value=?, updated_at=NOW() WHERE setting_key=?');
        $stmt->execute([$value,$key]); self::$cache=null;
    }
    public static function secret(string $key): string { $v=self::get($key); return $v !== '' ? decrypt_secret($v) : ''; }
    public static function setSecret(string $key, string $value): void { self::set($key, encrypt_secret($value)); }
    public static function rows(): array { return Database::connection()->query('SELECT * FROM settings ORDER BY group_name, sort_order, setting_key')->fetchAll(); }
    public static function clear(): void { self::$cache=null; }
}
