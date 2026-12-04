<?php
/**
 * Komut satırı kurulum aracı
 *   php database/install.php          -> tabloları oluşturur + demo veri yükler
 *   php database/install.php --empty  -> tabloları oluşturur, yalnızca yönetici hesabı açar
 *   php database/install.php --reset  -> TÜM verileri silip demo verilerini yeniden yükler
 */
if (PHP_SAPI !== 'cli') {
    exit('Yalnızca komut satırından çalıştırılabilir.');
}
define('SKIP_AUTO_INSTALL', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Core\Installer;

$args = array_slice($argv, 1);
if (in_array('--reset', $args, true)) {
    Installer::reset();
    echo "Veritabanı sıfırlandı ve demo verileri yüklendi.\n";
    exit(0);
}
try {
    DB::val('SELECT 1 FROM users LIMIT 1');
    echo "Veritabanı zaten kurulu. Sıfırlamak için --reset kullanın.\n";
    exit(0);
} catch (PDOException) {
}
$empty = in_array('--empty', $args, true);
Installer::install(!$empty);
if ($empty) {
    $email = readline('Yönetici e-posta: ') ?: 'admin@example.com';
    $pass = readline('Yönetici şifre (min 8): ') ?: bin2hex(random_bytes(6));
    DB::insert('users', ['name' => 'Yönetici', 'email' => strtolower($email), 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
    echo "Kurulum tamamlandı. Giriş: $email\n";
} else {
    echo "Kurulum tamamlandı. Demo giriş: admin@deftera.com / Demo1234!\n";
}
