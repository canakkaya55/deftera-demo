<?php
declare(strict_types=1);

// PHP yerleşik sunucusu (Docker/Render) router'ı HER istek için çağırır.
// Var olan statik dosyaları (css/js/görsel) olduğu gibi sun; aksi halde
// tümü uygulamaya yönlenip login HTML'i döner ve CSS/JS bozulur.
if (PHP_SAPI === 'cli-server') {
    $uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    $file = __DIR__ . $uri;
    // Sadece gerçek statik dosyalar (css/js/görsel). index.php gibi .php
    // uzantılı girişleri ASLA kısa devre yapma; onlar uygulamaya gitmeli.
    if ($uri !== '/' && !preg_match('/\.php$/i', $uri) && is_file($file)) {
        return false; // yerleşik sunucu dosyayı doğrudan sunsun
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers as C;

$routes = [
    // Kimlik
    'login'              => [C\AuthController::class, 'login'],
    'logout'             => [C\AuthController::class, 'logout'],
    'profile'            => [C\AuthController::class, 'profile'],

    'dashboard'          => [C\DashboardController::class, 'index'],

    // Firmalar (mükellefler)
    'company/switch'     => [C\CompanyController::class, 'switch'],
    'companies'          => [C\CompanyController::class, 'index'],
    'companies/create'   => [C\CompanyController::class, 'create'],
    'companies/edit'     => [C\CompanyController::class, 'edit'],
    'companies/save'     => [C\CompanyController::class, 'save'],
    'companies/delete'   => [C\CompanyController::class, 'delete'],

    // Cariler
    'contacts'           => [C\ContactController::class, 'index'],
    'contacts/create'    => [C\ContactController::class, 'form'],
    'contacts/edit'      => [C\ContactController::class, 'form'],
    'contacts/save'      => [C\ContactController::class, 'save'],
    'contacts/show'      => [C\ContactController::class, 'show'],
    'contacts/delete'    => [C\ContactController::class, 'delete'],
    'contacts/check'     => [C\ContactController::class, 'check'],
    'contacts/export'    => [C\ContactController::class, 'export'],

    // Ürün / Hizmet
    'products'           => [C\ProductController::class, 'index'],
    'products/create'    => [C\ProductController::class, 'form'],
    'products/edit'      => [C\ProductController::class, 'form'],
    'products/save'      => [C\ProductController::class, 'save'],
    'products/delete'    => [C\ProductController::class, 'delete'],

    // Faturalar
    'invoices'           => [C\InvoiceController::class, 'index'],
    'invoices/create'    => [C\InvoiceController::class, 'form'],
    'invoices/edit'      => [C\InvoiceController::class, 'form'],
    'invoices/save'      => [C\InvoiceController::class, 'save'],
    'invoices/show'      => [C\InvoiceController::class, 'show'],
    'invoices/approve'   => [C\InvoiceController::class, 'approve'],
    'invoices/cancel'    => [C\InvoiceController::class, 'cancel'],
    'invoices/delete'    => [C\InvoiceController::class, 'delete'],
    'invoices/print'     => [C\InvoiceController::class, 'print'],
    'invoices/xml'       => [C\InvoiceController::class, 'xml'],
    'invoices/copy'      => [C\InvoiceController::class, 'copy'],
    'invoices/import'    => [C\InvoiceController::class, 'importForm'],
    'invoices/import-run' => [C\InvoiceController::class, 'import'],
    'invoices/import-template' => [C\InvoiceController::class, 'importTemplate'],

    // e-Belge
    'ebelge'             => [C\EBelgeController::class, 'index'],
    'ebelge/send'        => [C\EBelgeController::class, 'send'],
    'ebelge/send-bulk'   => [C\EBelgeController::class, 'sendBulk'],
    'ebelge/query'       => [C\EBelgeController::class, 'query'],
    'ebelge/cancel'      => [C\EBelgeController::class, 'cancel'],
    'ebelge/inbox'       => [C\EBelgeController::class, 'inbox'],
    'ebelge/upload'      => [C\EBelgeController::class, 'upload'],
    'ebelge/fetch'       => [C\EBelgeController::class, 'fetch'],
    'ebelge/check-vkn'   => [C\EBelgeController::class, 'checkVkn'],
    'ebelge/logs'        => [C\EBelgeController::class, 'logs'],

    // Kasa & Banka
    'cash'               => [C\CashController::class, 'index'],
    'cash/account'       => [C\CashController::class, 'account'],
    'cash/account-save'  => [C\CashController::class, 'accountSave'],
    'cash/tx'            => [C\CashController::class, 'txForm'],
    'cash/tx-save'       => [C\CashController::class, 'txSave'],
    'cash/tx-delete'     => [C\CashController::class, 'txDelete'],
    'cash/transfer'      => [C\CashController::class, 'transfer'],

    // Raporlar
    'reports'            => [C\ReportController::class, 'index'],
    'reports/vat'        => [C\ReportController::class, 'vat'],
    'reports/balances'   => [C\ReportController::class, 'balances'],
    'reports/income'     => [C\ReportController::class, 'income'],
    'reports/sales'      => [C\ReportController::class, 'sales'],
    'reports/stock'      => [C\ReportController::class, 'stock'],

    // Ayarlar
    'settings'           => [C\SettingsController::class, 'company'],
    'settings/save'      => [C\SettingsController::class, 'companySave'],
    'settings/ebelge'    => [C\SettingsController::class, 'ebelge'],
    'settings/ebelge-save' => [C\SettingsController::class, 'ebelgeSave'],
    'settings/ebelge-test' => [C\SettingsController::class, 'ebelgeTest'],
    'users'              => [C\SettingsController::class, 'users'],
    'users/save'         => [C\SettingsController::class, 'userSave'],
    'activity'           => [C\SettingsController::class, 'activity'],
    'settings/reset-demo' => [C\SettingsController::class, 'resetDemo'],
];

$route = (string)($_GET['r'] ?? '');
if ($route === '') {
    $route = \App\Core\Auth::check() ? 'dashboard' : 'login';
}

if (!isset($routes[$route])) {
    abort(404, 'Aradığınız sayfa bulunamadı.');
}

[$class, $method] = $routes[$route];

try {
    (new $class())->$method();
} catch (\Throwable $e) {
    error_log('[Deftera] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    @file_put_contents(STORAGE_PATH . '/logs/app-' . date('Y-m-d') . '.log', '[' . now() . '] ' . $e . PHP_EOL, FILE_APPEND);
    abort(500, config('debug') ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : 'Beklenmeyen bir hata oluştu.');
}
