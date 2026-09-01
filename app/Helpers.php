<?php
function h(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function app_config(): array { static $c; if ($c === null) $c = require CONFIG_FILE; return $c; }
function base_url(string $path = ''): string {
    $base = rtrim((string)(app_config()['base_url'] ?? ''), '/');
    $path = ltrim($path, '/');
    if ($base !== '') return $base . ($path !== '' ? '/' . $path : '');
    return $path === '' ? '/' : '/' . $path;
}
function redirect(string $url): never { header('Location: ' . $url); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_token" value="' . h(csrf_token()) . '">'; }
function verify_csrf(?string $token): bool { return is_string($token) && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token); }
function require_csrf(): void { if (!verify_csrf($_POST['_token'] ?? null)) { http_response_code(419); exit('Security token expired. Please go back and try again.'); } }
function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) { $_SESSION['_flash'][$key] = $value; return null; }
    $v = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $v;
}
function random_key(int $bytes = 32): string { return bin2hex(random_bytes($bytes)); }
function encrypt_secret(string $plain): string {
    if ($plain === '') return '';
    $key = hash('sha256', (string)(app_config()['app_key'] ?? ''), true);
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Unable to encrypt secret.');
    return base64_encode($iv . $tag . $cipher);
}
function decrypt_secret(string $encoded): string {
    if ($encoded === '') return '';
    $raw = base64_decode($encoded, true); if ($raw === false || strlen($raw) < 29) return '';
    $iv = substr($raw,0,12); $tag=substr($raw,12,16); $cipher=substr($raw,28);
    $key = hash('sha256', (string)(app_config()['app_key'] ?? ''), true);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return is_string($plain) ? $plain : '';
}
function request_ip_hash(): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return hash_hmac('sha256', $ip, (string)(app_config()['app_key'] ?? 'vlc'));
}
function audit(string $action, string $entity = '', ?string $entityId = null, array $details = []): void {
    try {
        $stmt = Database::connection()->prepare('INSERT INTO audit_logs (admin_id, action, entity, entity_id, details_json, created_at) VALUES (?,?,?,?,?,NOW())');
        $stmt->execute([Auth::id(), $action, $entity, $entityId, json_encode($details, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]);
    } catch (Throwable) {}
}
function clean_filename(string $name): string {
    $name = preg_replace('/[^a-zA-Z0-9._-]+/', '-', $name) ?: 'file';
    return trim($name, '-.');
}
function clean_slug(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9-]+/', '-', $value) ?: '';
    $value = preg_replace('/-+/', '-', $value) ?: '';
    return trim($value, '-');
}

/**
 * Convert local VLC media paths into URLs that work whether VLC is installed at
 * the domain root or in a subfolder such as http://localhost/vlc.
 */
function media_url(?string $value): string {
    $value = trim((string)$value);
    if ($value === '') return '';
    if (preg_match('~^(?:data:|blob:|mailto:|tel:|#)~i', $value)) return $value;

    // If an old/live absolute URL points at a file that exists in this local VLC
    // uploads directory, prefer the local file automatically.
    if (preg_match('#^https?://#i', $value)) {
        $path = (string)(parse_url($value, PHP_URL_PATH) ?? '');
        if (preg_match('~/(uploads/.+)$~i', $path, $m)) {
            $relative = ltrim($m[1], '/');
            if (is_file(ROOT_PATH . '/' . $relative)) return base_url($relative);
        }
        return $value;
    }
    if (str_starts_with($value, '//')) return $value;

    $plain = ltrim($value, '/');
    if (str_starts_with($plain, 'uploads/') || str_starts_with($plain, 'assets/')) return base_url($plain);
    return $value;
}

function rewrite_local_media_urls(string $html): string {
    if ($html === '') return $html;
    $html = preg_replace_callback(
        '/\b(src|poster|data-src|data-course-image|href)=(\"|\')([^\"\']+)(\2)/i',
        function(array $m): string {
            $url = $m[3];
            $candidate = ltrim((string)(parse_url($url,PHP_URL_PATH) ?? $url), '/');
            if (!str_starts_with($candidate,'uploads/') && !str_starts_with(ltrim($url,'/'),'uploads/') && !str_starts_with(ltrim($url,'/'),'assets/')) return $m[0];
            return $m[1].'='.$m[2].h(media_url($url)).$m[4];
        },
        $html
    ) ?? $html;
    return preg_replace_callback(
        '/url\((\"|\')?([^\)\"\']+)(\1)?\)/i',
        function(array $m): string {
            $url = trim($m[2]);
            $path = (string)(parse_url($url,PHP_URL_PATH) ?? $url);
            $plain = ltrim($path,'/');
            if (!str_starts_with($plain,'uploads/') && !str_starts_with($plain,'assets/')) return $m[0];
            return 'url('.h(media_url($url)).')';
        },
        $html
    ) ?? $html;
}

/** Return an application asset URL with a filemtime version so replaced CSS/JS is never hidden by browser cache. */
function versioned_asset_url(string $path): string {
    $plain = ltrim($path, '/');
    $url = base_url($plain);
    $file = ROOT_PATH . '/' . $plain;
    $v = is_file($file) ? (string)filemtime($file) : (string)time();
    return $url . (str_contains($url, '?') ? '&' : '?') . 'v=' . rawurlencode($v);
}
