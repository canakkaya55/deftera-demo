<?php
/**
 * Deftera - Ön Muhasebe & e-Belge Yazılımı
 * Genel yapılandırma dosyası
 */
return [
    'app_name'  => 'Deftera',
    'app_url'   => '',            // Örn: https://muhasebe.firmaniz.com (boş = otomatik)
    'debug'     => false,         // Geliştirirken true yapabilirsiniz (hata ayrıntılarını gösterir)
    'timezone'  => 'Europe/Istanbul',

    // Demo modu: giriş ekranında demo bilgilerini gösterir, "Demo verilerini sıfırla" butonunu açar
    'demo_mode' => true,

    'db' => [
        // 'sqlite' (kurulum gerektirmez) veya 'mysql'
        'driver'      => 'sqlite',
        'sqlite_path' => __DIR__ . '/storage/database.sqlite',

        // MySQL / MariaDB ayarları (driver = mysql ise)
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'malipanel',
        'user'     => 'root',
        'pass'     => '',
        'charset'  => 'utf8mb4',
    ],

    'session_name'       => 'MALIPANELSESS',
    'login_max_attempts' => 5,     // 15 dakika içinde izin verilen hatalı giriş
    'upload_max_kb'      => 2048,  // Gelen e-Fatura XML yükleme limiti
];
