<?php
final class Auth
{
    public static function check(): bool { return !empty($_SESSION['admin_id']); }
    public static function id(): ?int { return self::check() ? (int)$_SESSION['admin_id'] : null; }
    public static function user(): ?array {
        if (!self::check()) return null;
        static $u=null; if ($u !== null) return $u;
        $stmt=Database::connection()->prepare('SELECT id,name,email,role,last_login_at FROM admins WHERE id=? AND is_active=1');
        $stmt->execute([self::id()]); $u=$stmt->fetch() ?: null; return $u;
    }
    public static function attempt(string $email,string $password): bool {
        $stmt=Database::connection()->prepare('SELECT * FROM admins WHERE email=? AND is_active=1 LIMIT 1');
        $stmt->execute([strtolower(trim($email))]); $u=$stmt->fetch();
        if (!$u || !password_verify($password,$u['password_hash'])) return false;
        session_regenerate_id(true); $_SESSION['admin_id']=(int)$u['id'];
        Database::connection()->prepare('UPDATE admins SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]);
        audit('login','admin',(string)$u['id']); return true;
    }
    public static function logout(): void { if (self::check()) audit('logout','admin',(string)self::id()); $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); } session_destroy(); }
    public static function require(): void { if (!self::check()) { $_SESSION['intended']=$_SERVER['REQUEST_URI']??''; redirect(base_url('admin/login.php')); } }
}
