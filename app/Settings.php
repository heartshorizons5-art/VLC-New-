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
    public static function ensureHeroSettings(): void {
        $defaults = [
            ['hero_mode','slider','Homepage Hero','Hero display mode','select_hero_mode',10],
            ['hero_video_url','https://videos.pexels.com/video-files/6985337/6985337-uhd_3840_2160_25fps.mp4','Homepage Hero','Desktop video URL (1920x1080)','url',20],
            ['hero_mobile_video_url','','Homepage Hero','Mobile video URL (optional)','url',25],
            ['hero_video_fit','cover','Homepage Hero','Video fit mode','select_video_fit',30],
            ['hero_video_position','center center','Homepage Hero','Video position','select_video_position',35],
            ['hero_video_poster_url','https://images.pexels.com/photos/9159087/pexels-photo-9159087.jpeg?auto=compress&cs=tinysrgb&w=1600','Homepage Hero','Video poster / fallback image URL','url',40],
            ['hero_video_overlay','38','Homepage Hero','Background video overlay (%)','number',50],
        ];
        $stmt = Database::connection()->prepare(
            'INSERT INTO settings(setting_key,setting_value,group_name,label,field_type,sort_order,updated_at) VALUES(?,?,?,?,?,?,NOW()) '
            .'ON DUPLICATE KEY UPDATE group_name=VALUES(group_name),label=VALUES(label),field_type=VALUES(field_type),sort_order=VALUES(sort_order)'
        );
        foreach ($defaults as $row) $stmt->execute($row);
        self::$cache = null;
    }
    public static function rows(): array {
        self::ensureHeroSettings();
        return Database::connection()->query('SELECT * FROM settings ORDER BY group_name, sort_order, setting_key')->fetchAll();
    }
    public static function clear(): void { self::$cache=null; }
}
