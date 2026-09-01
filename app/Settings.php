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

    private static function ensureRows(array $defaults): void
    {
        if (!Database::tableExists('settings')) return;
        $stmt = Database::connection()->prepare(
            'INSERT INTO settings(setting_key,setting_value,group_name,label,field_type,sort_order,updated_at) VALUES(?,?,?,?,?,?,NOW()) '
            .'ON DUPLICATE KEY UPDATE group_name=VALUES(group_name),label=VALUES(label),field_type=VALUES(field_type),sort_order=VALUES(sort_order)'
        );
        foreach ($defaults as $row) $stmt->execute($row);
        self::$cache = null;
    }

    public static function ensureHeroSettings(): void {
        self::ensureRows([
            ['hero_mode','slider','Homepage Hero','Hero display mode','select_hero_mode',10],
            ['hero_video_url','https://videos.pexels.com/video-files/6985337/6985337-uhd_3840_2160_25fps.mp4','Homepage Hero','Desktop video URL (1920x1080)','url',20],
            ['hero_mobile_video_url','','Homepage Hero','Mobile video URL (optional)','url',25],
            ['hero_video_fit','cover','Homepage Hero','Video fit mode','select_video_fit',30],
            ['hero_video_position','center center','Homepage Hero','Video position','select_video_position',35],
            ['hero_video_poster_url','https://images.pexels.com/photos/9159087/pexels-photo-9159087.jpeg?auto=compress&cs=tinysrgb&w=1600','Homepage Hero','Video poster / fallback image URL','url',40],
            ['hero_video_overlay','38','Homepage Hero','Background video overlay (%)','number',50],
        ]);
    }

    public static function ensureCmsSettings(): void
    {
        self::ensureRows([
            ['skip_link_label','Skip to content','Header','Skip link label','text',5],
            ['language_label','Language','Header','Language button label','text',25],
            ['language_search_placeholder','Search language','Header','Language search placeholder','text',26],
            ['accessibility_label','Accessibility','Header','Accessibility button label','text',27],
            ['mega_menu_image_alt','Virtual Learning College','Header','Default mega menu image alt text','text',80],

            ['footer_quick_links_heading','Quick Links','Footer','Quick links heading','text',50],
            ['footer_company_heading','Company Info','Footer','Company info heading','text',60],
            ['footer_contact_heading','Contact Info','Footer','Contact info heading','text',70],
            ['footer_company_number_label','Company Number','Footer','Company number label','text',80],
            ['footer_charity_number_label','Charity Number','Footer','Charity number label','text',90],
            ['footer_working_hours_label','Working Hours','Footer','Working hours label','text',100],
            ['footer_reception_label','Main Reception','Footer','Reception phone label','text',110],

            ['a11y_enabled','1','Accessibility','Enable accessibility / dyslexia toolkit','checkbox',10],
            ['a11y_title','Reading & accessibility tools','Accessibility','Panel title','text',20],
            ['a11y_intro','Adjust fonts, spacing, colour tint, line focus and read-aloud to suit your reading preference.','Accessibility','Panel introduction','textarea',30],
            ['a11y_floating_label','Reading tools','Accessibility','Floating button label','text',40],
            ['a11y_show_header_button','1','Accessibility','Show accessibility button in header','checkbox',50],

            ['home_feature_video_enabled','1','Homepage Video','Show boxed YouTube video section','checkbox',10],
            ['home_feature_video_url','https://www.youtube.com/watch?v=zW4ThCp7Djw','Homepage Video','YouTube video URL','url',20],
            ['home_feature_video_title','Virtual Learning College video','Homepage Video','Video accessibility title','text',30],
            ['home_feature_video_fallback_image','https://i.ytimg.com/vi/zW4ThCp7Djw/hqdefault.jpg','Homepage Video','Fallback / poster image','text',40],


            ['quick_contact_enabled','1','Quick Contact Popup','Enable Get in Touch popup','checkbox',10],
            ['quick_contact_button_label','Get in Touch','Quick Contact Popup','Header button label','text',20],
            ['quick_contact_title','Get in Touch','Quick Contact Popup','Popup title','text',30],
            ['quick_contact_intro','Send us your details and a short message. Our team will get back to you as soon as possible.','Quick Contact Popup','Popup introduction','textarea',40],
            ['quick_contact_submit_label','Send Message','Quick Contact Popup','Submit button label','text',50],
            ['quick_contact_success_message','Thank you. Your message has been received and our team will contact you shortly.','Quick Contact Popup','Success message','textarea',60],
        ]);
        self::ensureHeroSettings();
    }

    public static function rows(): array {
        self::ensureCmsSettings();
        return Database::connection()->query('SELECT * FROM settings ORDER BY group_name, sort_order, setting_key')->fetchAll();
    }
    public static function clear(): void { self::$cache=null; }
}
