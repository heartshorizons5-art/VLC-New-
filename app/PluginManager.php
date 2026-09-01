<?php
final class PluginManager
{
    private static array $actions = [];
    private static array $filters = [];
    private static array $shortcodes = [];
    private static array $adminPages = [];
    private static array $loaded = [];
    private static ?string $currentPlugin = null;

    public static function pluginDir(): string { return ROOT_PATH . '/plugins'; }

    public static function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        self::$actions[$hook][$priority][] = $callback;
    }

    public static function doAction(string $hook, mixed ...$args): void
    {
        if (empty(self::$actions[$hook])) return;
        ksort(self::$actions[$hook]);
        foreach (self::$actions[$hook] as $callbacks) {
            foreach ($callbacks as $callback) $callback(...$args);
        }
    }

    public static function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        self::$filters[$hook][$priority][] = $callback;
    }

    public static function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        if (empty(self::$filters[$hook])) return $value;
        ksort(self::$filters[$hook]);
        foreach (self::$filters[$hook] as $callbacks) {
            foreach ($callbacks as $callback) $value = $callback($value, ...$args);
        }
        return $value;
    }

    public static function registerShortcode(string $tag, callable $callback): void
    {
        $tag = strtolower(trim($tag));
        if (preg_match('/^[a-z0-9_-]{2,60}$/', $tag)) self::$shortcodes[$tag] = $callback;
    }

    public static function registerAdminPage(string $slug, string $label, callable $callback): void
    {
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9_-]{2,80}$/', $slug)) return;
        self::$adminPages[$slug] = [
            'slug' => $slug,
            'label' => trim($label) !== '' ? trim($label) : $slug,
            'callback' => $callback,
            'plugin' => self::$currentPlugin,
        ];
    }

    public static function adminPages(): array { return array_values(self::$adminPages); }
    public static function adminPage(string $slug): ?array { return self::$adminPages[$slug] ?? null; }
    public static function currentPlugin(): ?string { return self::$currentPlugin; }

    public static function renderShortcodes(string $html): string
    {
        if (!self::$shortcodes || !str_contains($html, '[')) return $html;
        return preg_replace_callback(
            '/\[([a-zA-Z0-9_-]+)([^\]]*)\](?:([\s\S]*?)\[\/\1\])?/',
            function(array $m): string {
                $tag = strtolower($m[1]);
                if (!isset(self::$shortcodes[$tag])) return $m[0];
                $attrs = self::parseAttributes($m[2] ?? '');
                $content = $m[3] ?? '';
                try {
                    return (string)call_user_func(self::$shortcodes[$tag], $attrs, $content, $tag);
                } catch (Throwable $e) {
                    error_log('VLC shortcode error ['.$tag.']: '.$e->getMessage());
                    return '';
                }
            },
            $html
        ) ?? $html;
    }

    private static function parseAttributes(string $raw): array
    {
        $attrs = [];
        if (preg_match_all('/([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s]+))/', $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) $attrs[strtolower($m[1])] = $m[2] !== '' ? $m[2] : ($m[3] !== '' ? $m[3] : ($m[4] ?? ''));
        }
        return $attrs;
    }

    public static function discover(): array
    {
        $dir = self::pluginDir();
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $items = [];
        foreach (glob($dir.'/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $manifestFile = $folder.'/plugin.json';
            $mainFile = $folder.'/plugin.php';
            if (!is_file($manifestFile) || !is_file($mainFile)) continue;
            $manifest = json_decode((string)file_get_contents($manifestFile), true);
            if (!is_array($manifest)) continue;
            $slug = self::cleanSlug((string)($manifest['slug'] ?? basename($folder)));
            if ($slug === '') continue;
            $items[$slug] = [
                'slug' => $slug,
                'name' => trim((string)($manifest['name'] ?? $slug)),
                'version' => trim((string)($manifest['version'] ?? '1.0.0')),
                'description' => trim((string)($manifest['description'] ?? '')),
                'author' => trim((string)($manifest['author'] ?? '')),
                'folder' => $folder,
                'main_file' => $mainFile,
            ];
        }
        ksort($items);
        return $items;
    }

    public static function syncRegistry(): void
    {
        if (!Database::tableExists('plugins')) return;
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO plugins(slug,name,version,description,author,is_active,installed_at,updated_at) VALUES(?,?,?,?,?,0,NOW(),NOW()) '
            .'ON DUPLICATE KEY UPDATE name=VALUES(name),version=VALUES(version),description=VALUES(description),author=VALUES(author),updated_at=NOW()'
        );
        foreach (self::discover() as $plugin) {
            $stmt->execute([$plugin['slug'],$plugin['name'],$plugin['version'],$plugin['description'],$plugin['author']]);
        }
    }

    public static function rows(): array
    {
        self::syncRegistry();
        $discovered = self::discover();
        $rows = Database::tableExists('plugins')
            ? Database::connection()->query('SELECT * FROM plugins ORDER BY name,slug')->fetchAll()
            : [];
        foreach ($rows as &$row) {
            $row['is_installed'] = isset($discovered[$row['slug']]);
            if ($row['is_installed']) $row['folder'] = $discovered[$row['slug']]['folder'];
        }
        unset($row);
        return $rows;
    }

    public static function setActive(string $slug, bool $active): void
    {
        $slug = self::cleanSlug($slug);
        if ($slug === '' || !isset(self::discover()[$slug])) throw new RuntimeException('Plugin files were not found.');
        $stmt = Database::connection()->prepare('UPDATE plugins SET is_active=?, updated_at=NOW() WHERE slug=?');
        $stmt->execute([$active ? 1 : 0, $slug]);
    }

    public static function bootActive(): void
    {
        if (!Database::tableExists('plugins')) return;
        self::syncRegistry();
        $active = Database::connection()->query('SELECT slug FROM plugins WHERE is_active=1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        $discovered = self::discover();
        foreach ($active as $slug) {
            if (!isset($discovered[$slug]) || isset(self::$loaded[$slug])) continue;
            self::$currentPlugin = $slug;
            try {
                require $discovered[$slug]['main_file'];
                self::$loaded[$slug] = true;
            } catch (Throwable $e) {
                error_log('VLC plugin failed ['.$slug.']: '.$e->getMessage());
            } finally {
                self::$currentPlugin = null;
            }
        }
    }

    public static function installZip(string $tmpFile): array
    {
        if (!class_exists('ZipArchive')) return ['ok'=>false,'message'=>'PHP ZipArchive is not enabled. Copy the plugin folder manually into /plugins instead.'];
        if (!is_file($tmpFile)) return ['ok'=>false,'message'=>'Uploaded ZIP could not be read.'];

        $zip = new ZipArchive();
        if ($zip->open($tmpFile) !== true) return ['ok'=>false,'message'=>'The ZIP file could not be opened.'];
        for ($i=0; $i<$zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            $normalized = str_replace('\\','/',$name);
            if ($normalized === '' || str_starts_with($normalized,'/') || preg_match('#(^|/)\.\.(/|$)#',$normalized) || str_contains($normalized,":") || str_contains($normalized,"\0")) {
                $zip->close();
                return ['ok'=>false,'message'=>'Unsafe file path detected in plugin ZIP.'];
            }
        }

        $base = self::pluginDir();
        if (!is_dir($base)) @mkdir($base,0775,true);
        $temp = $base.'/.install-'.bin2hex(random_bytes(6));
        @mkdir($temp,0775,true);
        if (!$zip->extractTo($temp)) {
            $zip->close(); self::deleteTree($temp);
            return ['ok'=>false,'message'=>'Plugin ZIP could not be extracted.'];
        }
        $zip->close();

        $manifestPath = null;
        if (is_file($temp.'/plugin.json')) $manifestPath = $temp.'/plugin.json';
        else {
            foreach (glob($temp.'/*/plugin.json') ?: [] as $candidate) { $manifestPath = $candidate; break; }
        }
        if (!$manifestPath) { self::deleteTree($temp); return ['ok'=>false,'message'=>'plugin.json was not found at the plugin root.']; }
        $root = dirname($manifestPath);
        if (!is_file($root.'/plugin.php')) { self::deleteTree($temp); return ['ok'=>false,'message'=>'plugin.php was not found beside plugin.json.']; }

        $manifest = json_decode((string)file_get_contents($manifestPath), true);
        if (!is_array($manifest)) { self::deleteTree($temp); return ['ok'=>false,'message'=>'plugin.json is not valid JSON.']; }
        $slug = self::cleanSlug((string)($manifest['slug'] ?? basename($root)));
        if ($slug === '') { self::deleteTree($temp); return ['ok'=>false,'message'=>'Plugin slug is invalid.']; }
        $dest = $base.'/'.$slug;
        if (is_dir($dest)) { self::deleteTree($temp); return ['ok'=>false,'message'=>'A plugin with this slug already exists. Delete it first if you want to replace it.']; }

        if ($root === $temp) {
            if (!@rename($temp,$dest)) { self::deleteTree($temp); return ['ok'=>false,'message'=>'Could not move the plugin into the plugins folder.']; }
        } else {
            if (!@rename($root,$dest)) { self::deleteTree($temp); return ['ok'=>false,'message'=>'Could not move the plugin into the plugins folder.']; }
            self::deleteTree($temp);
        }
        self::syncRegistry();
        return ['ok'=>true,'message'=>'Plugin installed. Activate it when ready.','slug'=>$slug];
    }

    public static function remove(string $slug): void
    {
        $slug = self::cleanSlug($slug);
        if ($slug === '') throw new RuntimeException('Invalid plugin.');
        $stmt = Database::connection()->prepare('SELECT is_active FROM plugins WHERE slug=?');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if ($row && (int)$row['is_active'] === 1) throw new RuntimeException('Deactivate the plugin before deleting it.');
        $folder = self::pluginDir().'/'.$slug;
        if (is_dir($folder)) self::deleteTree($folder);
        Database::connection()->prepare('DELETE FROM plugins WHERE slug=?')->execute([$slug]);
    }

    private static function cleanSlug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9_-]+/','-',$slug) ?? '';
        return trim($slug,'-_');
    }

    private static function deleteTree(string $dir): void
    {
        if (!is_dir($dir)) return;
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir.'/'.$item;
            if (is_dir($path) && !is_link($path)) self::deleteTree($path); else @unlink($path);
        }
        @rmdir($dir);
    }
}

function add_action(string $hook, callable $callback, int $priority=10): void { PluginManager::addAction($hook,$callback,$priority); }
function do_action(string $hook, mixed ...$args): void { PluginManager::doAction($hook,...$args); }
function add_filter(string $hook, callable $callback, int $priority=10): void { PluginManager::addFilter($hook,$callback,$priority); }
function apply_filters(string $hook, mixed $value, mixed ...$args): mixed { return PluginManager::applyFilters($hook,$value,...$args); }
function add_shortcode(string $tag, callable $callback): void { PluginManager::registerShortcode($tag,$callback); }
function register_plugin_admin_page(string $slug, string $label, callable $callback): void { PluginManager::registerAdminPage($slug,$label,$callback); }
