<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\DemoSeeder;

final class Installer
{
    private const TABLES = [
        'activity_log', 'login_attempts', 'gib_users', 'ebelge_logs', 'number_series', 'transactions',
        'accounts', 'invoice_lines', 'invoices', 'products', 'contacts', 'user_companies', 'companies', 'users',
    ];

    public static function ensureInstalled(): void
    {
        if (DB::driver() === 'sqlite') {
            $path = config('db.sqlite_path');
            if (is_file($path) && filesize($path) > 0) {
                return;
            }
        } else {
            try {
                DB::val('SELECT 1 FROM users LIMIT 1');
                return;
            } catch (\PDOException) {
                // tablolar yok, kurulum yapılacak
            }
        }
        self::install(true);
    }

    public static function install(bool $withDemo = true): void
    {
        $sql = (string)file_get_contents(BASE_PATH . '/database/schema.sql');
        foreach (self::statements($sql) as $stmt) {
            DB::pdo()->exec($stmt);
        }
        if ($withDemo) {
            DemoSeeder::run();
        }
    }

    /** Demo verilerini tamamen sıfırlar */
    public static function reset(): void
    {
        if (DB::driver() === 'mysql') {
            DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (self::TABLES as $t) {
                DB::pdo()->exec("DROP TABLE IF EXISTS $t");
            }
            DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
        } else {
            DB::pdo()->exec('PRAGMA foreign_keys = OFF');
            foreach (self::TABLES as $t) {
                DB::pdo()->exec("DROP TABLE IF EXISTS $t");
            }
            DB::pdo()->exec('PRAGMA foreign_keys = ON');
        }
        foreach (glob(STORAGE_PATH . '/ebelge/*/*.xml') ?: [] as $f) {
            @unlink($f);
        }
        self::install(true);
    }

    private static function statements(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $isMysql = DB::driver() === 'mysql';
        $out = [];
        foreach (explode(';', $sql) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') {
                continue;
            }
            if ($isMysql) {
                $stmt = str_replace('INTEGER PRIMARY KEY AUTOINCREMENT', 'INT AUTO_INCREMENT PRIMARY KEY', $stmt);
                $stmt = str_replace('INTEGER', 'INT', $stmt);
                if (str_starts_with($stmt, 'CREATE TABLE')) {
                    $stmt .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci';
                }
            }
            $out[] = $stmt;
        }
        return $out;
    }
}
