<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kimlik doğrulama + aktif firma (mükellef) yönetimi.
 * admin  : Mali müşavir / sistem yöneticisi - tüm firmalar, kullanıcı yönetimi
 * user   : Yalnızca atanmış firmalara erişir
 */
final class Auth
{
    private static ?array $user = null;
    private static ?array $company = null;

    public static function attempt(string $email, string $password): bool|string
    {
        $email = mb_strtolower(trim($email));
        $ip = client_ip();
        $since = date('Y-m-d H:i:s', time() - 900);
        // Aynı IP + e-posta için limit; ayrıca tek IP'den toplu denemeye karşı 4 kat genel limit
        $max = (int)config('login_max_attempts', 5);
        $fails = (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND email = ? AND created_at > ?', [$ip, $email, $since]);
        $ipFails = (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [$ip, $since]);
        if ($fails >= $max || $ipFails >= $max * 4) {
            return 'Çok fazla hatalı deneme yapıldı. Lütfen 15 dakika sonra tekrar deneyin.';
        }

        $user = DB::one('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            DB::insert('login_attempts', ['ip' => $ip, 'email' => $email, 'created_at' => now()]);
            return 'E-posta veya şifre hatalı.';
        }
        if (!(int)$user['is_active']) {
            return 'Hesabınız pasif durumdadır.';
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }

        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        DB::exec('DELETE FROM login_attempts WHERE email = ?', [$email]);
        DB::update('users', ['last_login_at' => now()], 'id = ?', [$user['id']]);

        $companies = self::companies();
        if ($companies) {
            $_SESSION['cid'] = (int)$companies[0]['id'];
        }
        activity('Giriş yapıldı');
        return true;
    }

    public static function logout(): void
    {
        activity('Çıkış yapıldı');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$user === null && !empty($_SESSION['uid'])) {
            self::$user = DB::one('SELECT id, name, email, role, is_active FROM users WHERE id = ? AND is_active = 1', [(int)$_SESSION['uid']]);
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int)(self::user()['id'] ?? 0);
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            abort(403, 'Bu sayfaya yalnızca yöneticiler erişebilir.');
        }
    }

    /** Kullanıcının erişebildiği firmalar */
    public static function companies(): array
    {
        if (self::isAdmin()) {
            return DB::all('SELECT id, title, vkn FROM companies ORDER BY title');
        }
        return DB::all(
            'SELECT c.id, c.title, c.vkn FROM companies c JOIN user_companies uc ON uc.company_id = c.id WHERE uc.user_id = ? ORDER BY c.title',
            [self::id()]
        );
    }

    public static function canAccessCompany(int $companyId): bool
    {
        if (self::isAdmin()) {
            return (bool)DB::val('SELECT 1 FROM companies WHERE id = ?', [$companyId]);
        }
        return (bool)DB::val('SELECT 1 FROM user_companies WHERE user_id = ? AND company_id = ?', [self::id(), $companyId]);
    }

    public static function setCompany(int $companyId): bool
    {
        if (!self::canAccessCompany($companyId)) {
            return false;
        }
        $_SESSION['cid'] = $companyId;
        self::$company = null;
        return true;
    }

    public static function companyId(): int
    {
        $cid = (int)($_SESSION['cid'] ?? 0);
        if ($cid && self::check() && !self::canAccessCompany($cid)) {
            unset($_SESSION['cid']);
            return 0;
        }
        return $cid;
    }

    public static function company(): ?array
    {
        if (self::$company === null && self::companyId()) {
            self::$company = DB::one('SELECT * FROM companies WHERE id = ?', [self::companyId()]);
        }
        return self::$company;
    }

    /** Firma seçilmemişse firma seçimine yönlendirir */
    public static function requireCompany(): int
    {
        self::requireLogin();
        $cid = self::companyId();
        if (!$cid) {
            $companies = self::companies();
            if ($companies) {
                self::setCompany((int)$companies[0]['id']);
                return (int)$companies[0]['id'];
            }
            if (self::isAdmin()) {
                flash('warning', 'Devam etmek için önce bir firma (mükellef) oluşturun.');
                redirect('companies/create');
            }
            abort(403, 'Hesabınıza atanmış bir firma bulunmuyor. Yöneticinizle iletişime geçin.');
        }
        return $cid;
    }
}
