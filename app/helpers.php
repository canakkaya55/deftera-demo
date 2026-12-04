<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** HTML çıktı kaçışı (XSS koruması) */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Para birimi biçimi: 1.234,56 ₺ */
function money(mixed $value, string $currency = 'TRY'): string
{
    $symbol = ['TRY' => '₺', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'][$currency] ?? $currency;
    return number_format((float)$value, 2, ',', '.') . ' ' . $symbol;
}

function num(mixed $value, int $decimals = 2): string
{
    $s = number_format((float)$value, $decimals, ',', '.');
    if ($decimals > 2 && str_contains($s, ',')) { // miktar/birim fiyat: gereksiz sıfırları at
        $s = rtrim(rtrim($s, '0'), ',');
    }
    return $s;
}

/** Türkçe girilmiş sayıyı float'a çevirir: "1.234,56" / "1234.56" / "1234,56" */
function parse_num(mixed $value): float
{
    if (is_int($value) || is_float($value)) {
        return (float)$value;
    }
    $v = trim((string)$value);
    if ($v === '') {
        return 0.0;
    }
    $v = str_replace([' ', '₺'], '', $v);
    if (str_contains($v, ',') && str_contains($v, '.')) {
        $v = str_replace('.', '', $v);
    } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $v)) {
        $v = str_replace('.', '', $v); // 18.000 => 18000 (binlik ayırıcı)
    }
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float)$v : 0.0;
}

function r2(float $v): float
{
    return round($v + 0.0, 2);
}

function dt(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    return date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $ts);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function base_url(): string
{
    $configured = rtrim((string)config('app_url', ''), '/');
    if ($configured !== '') {
        return $configured;
    }
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $dir;
}

/** Rota URL'i üretir: url('invoices/edit', ['id' => 5]) */
function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return base_url() . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function back(string $fallback = 'dashboard'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function flash(string $type, string $message, bool $html = false): void
{
    // Varsayılan: mesaj kaçışlanır. $html=true yalnızca önceden e() ile kaçışlanmış içerik için.
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $html ? $message : e($message)];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function set_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function input(string $key, mixed $default = null): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function input_int(string $key, int $default = 0): int
{
    $v = input($key);
    return is_numeric($v) ? (int)$v : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function require_post(): void
{
    if (!is_post()) {
        abort(405, 'Bu işlem yalnızca POST ile yapılabilir.');
    }
    Csrf::verify();
}

function csrf_field(): string
{
    return Csrf::field();
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $title = ['403' => 'Yetkisiz erişim', '404' => 'Sayfa bulunamadı', '405' => 'Geçersiz istek', '419' => 'Oturum süresi doldu'][(string)$code] ?? 'Hata';
    view('errors/error', ['code' => $code, 'title' => $title, 'message' => $message], Auth::check() ? 'layouts/app' : 'layouts/auth');
    exit;
}

/** View render: views/{name}.php dosyasını layout içinde basar */
function view(string $name, array $data = [], ?string $layout = 'layouts/app'): void
{
    $file = VIEW_PATH . '/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException("View bulunamadı: $name");
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
        return;
    }
    $pageTitle = $data['title'] ?? config('app_name');
    require VIEW_PATH . '/' . $layout . '.php';
    clear_old();
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require VIEW_PATH . '/' . $name . '.php';
}

function json_response(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function uuid_v4(): string
{
    $d = random_bytes(16);
    $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
    $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
    return strtoupper(vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4)));
}

function client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
    // Yerel ters proxy / tünel (Cloudflare) arkasında gerçek ziyaretçi IP'si.
    // Başlık yalnızca istek localhost'tan geliyorsa dikkate alınır (sahteciliğe karşı).
    if (in_array($ip, ['127.0.0.1', '::1'], true)) {
        $fwd = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
        if (filter_var($fwd, FILTER_VALIDATE_IP)) {
            $ip = $fwd;
        }
    }
    return substr($ip, 0, 45);
}

function active_menu(string $prefix): string
{
    $r = (string)($_GET['r'] ?? 'dashboard');
    return ($r === $prefix || str_starts_with($r, $prefix . '/')) ? 'active' : '';
}

function selected(mixed $a, mixed $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function checked(mixed $v): string
{
    return $v ? 'checked' : '';
}

/** Sayfalama yardımcısı */
function paginate(int $total, int $perPage = 25): array
{
    $page = max(1, input_int('page', 1));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function page_url(int $page): string
{
    $q = $_GET;
    $q['page'] = $page;
    return base_url() . '/index.php?' . http_build_query($q);
}

/** Basit aktivite kaydı */
function activity(string $action, string $details = ''): void
{
    try {
        \App\Core\DB::insert('activity_log', [
            'company_id' => Auth::companyId() ?: null,
            'user_id'    => Auth::id() ?: null,
            'action'     => mb_substr($action, 0, 100),
            'details'    => mb_substr($details, 0, 1000),
            'ip'         => client_ip(),
            'created_at' => now(),
        ]);
    } catch (Throwable) {
        // Log yazılamazsa işlemi durdurma
    }
}

function badge_status(string $status): string
{
    $map = [
        'TASLAK'     => ['secondary', 'Taslak'],
        'ONAYLI'     => ['primary', 'Onaylı'],
        'IPTAL'      => ['danger', 'İptal'],
        'KUYRUKTA'   => ['info', 'Kuyrukta'],
        'GONDERILDI' => ['warning', 'Gönderildi'],
        'BASARILI'   => ['success', 'Başarılı'],
        'KABUL'      => ['success', 'Kabul Edildi'],
        'RED'        => ['danger', 'Reddedildi'],
        'HATA'       => ['danger', 'Hata'],
        'GELEN'      => ['info', 'Gelen'],
    ];
    [$cls, $label] = $map[$status] ?? ['light', $status ?: '-'];
    return '<span class="badge text-bg-' . $cls . '">' . e($label) . '</span>';
}

function doc_type_label(string $t): string
{
    return ['EFATURA' => 'e-Fatura', 'EARSIV' => 'e-Arşiv', 'KAGIT' => 'Kağıt'][$t] ?? $t;
}

function unit_label(string $code): string
{
    return \App\Services\Codes::UNITS[$code] ?? $code;
}

/** CSV indirme (Excel uyumlu: UTF-8 BOM, ; ayırıcı, formül enjeksiyonu koruması) */
function csv_download(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $safe = fn($v) => (is_string($v) && preg_match('/^[=+@\t\r]/', $v)) ? "'" . $v : $v;
    fputcsv($out, $header, ';', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, array_map($safe, $r), ';', '"', '');
    }
    fclose($out);
    exit;
}
