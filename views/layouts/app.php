<?php
use App\Core\Auth;

$user = Auth::user();
$company = Auth::company();
$companies = Auth::companies();
?><!DOCTYPE html>
<html lang="tr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($pageTitle) ?> · <?= e(config('app_name')) ?></title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('app.css') ?>" rel="stylesheet">
    <link rel="manifest" href="<?= base_url() ?>/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Deftera">
    <link rel="apple-touch-icon" href="<?= base_url() ?>/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url() ?>/icons/favicon-32.png">
    <script>document.documentElement.dataset.bsTheme = localStorage.getItem('mp-theme') || 'light';</script>
    <script>if('serviceWorker' in navigator){addEventListener('load',function(){navigator.serviceWorker.register('<?= base_url() ?>/sw.js',{scope:'<?= base_url() ?>/'}).catch(function(){})})}</script>
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= url('dashboard') ?>">
            <span class="brand-logo"><i class="bi bi-calculator"></i></span>
            <span><?= e(config('app_name')) ?><small>Ön Muhasebe &amp; e-Belge</small></span>
        </a>

        <nav class="nav-side">
            <a class="<?= active_menu('dashboard') ?>" href="<?= url('dashboard') ?>"><i class="bi bi-speedometer2"></i> Gösterge Paneli</a>

            <div class="nav-title">Satış &amp; Alış</div>
            <a class="<?= ($_GET['r'] ?? '') === 'invoices' && ($_GET['dir'] ?? 'satis') === 'satis' ? 'active' : '' ?>" href="<?= url('invoices', ['dir' => 'satis']) ?>"><i class="bi bi-receipt"></i> Satış Faturaları</a>
            <a class="<?= ($_GET['r'] ?? '') === 'invoices' && ($_GET['dir'] ?? '') === 'alis' ? 'active' : '' ?>" href="<?= url('invoices', ['dir' => 'alis']) ?>"><i class="bi bi-bag"></i> Alış Faturaları</a>
            <a class="<?= active_menu('contacts') ?>" href="<?= url('contacts') ?>"><i class="bi bi-people"></i> Cari Hesaplar</a>
            <a class="<?= active_menu('products') ?>" href="<?= url('products') ?>"><i class="bi bi-box-seam"></i> Ürün &amp; Hizmetler</a>

            <div class="nav-title">e-Dönüşüm</div>
            <a class="<?= ($_GET['r'] ?? '') === 'ebelge' ? 'active' : '' ?>" href="<?= url('ebelge') ?>"><i class="bi bi-send-check"></i> Giden e-Belgeler</a>
            <a class="<?= active_menu('ebelge/inbox') ?>" href="<?= url('ebelge/inbox') ?>"><i class="bi bi-inbox"></i> Gelen e-Faturalar</a>
            <a class="<?= active_menu('ebelge/logs') ?>" href="<?= url('ebelge/logs') ?>"><i class="bi bi-journal-text"></i> e-Belge Günlüğü</a>

            <div class="nav-title">Finans</div>
            <a class="<?= active_menu('cash') ?>" href="<?= url('cash') ?>"><i class="bi bi-wallet2"></i> Kasa &amp; Banka</a>
            <a class="<?= active_menu('reports') ?>" href="<?= url('reports') ?>"><i class="bi bi-graph-up-arrow"></i> Raporlar</a>

            <div class="nav-title">Yönetim</div>
            <a class="<?= active_menu('companies') ?>" href="<?= url('companies') ?>"><i class="bi bi-buildings"></i> Firmalar <?= Auth::isAdmin() ? '<span class="badge bg-primary-subtle text-primary-emphasis ms-auto">MM</span>' : '' ?></a>
            <a class="<?= active_menu('settings') ?>" href="<?= url('settings') ?>"><i class="bi bi-gear"></i> Ayarlar</a>
            <?php if (Auth::isAdmin()): ?>
                <a class="<?= active_menu('users') ?>" href="<?= url('users') ?>"><i class="bi bi-person-gear"></i> Kullanıcılar</a>
            <?php endif; ?>
            <a class="<?= active_menu('activity') ?>" href="<?= url('activity') ?>"><i class="bi bi-clock-history"></i> İşlem Geçmişi</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-link text-body d-lg-none p-0 me-2" type="button" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list fs-3"></i></button>

            <?php if ($companies): ?>
                <form method="post" action="<?= url('company/switch') ?>" class="company-switch">
                    <?= csrf_field() ?>
                    <i class="bi bi-building"></i>
                    <select name="company_id" class="form-select form-select-sm" onchange="this.form.submit()" title="Aktif firma">
                        <?php foreach ($companies as $co): ?>
                            <option value="<?= (int)$co['id'] ?>" <?= selected($co['id'], $company['id'] ?? 0) ?>><?= e($co['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>

            <div class="ms-auto d-flex align-items-center gap-2">
                <div class="dropdown d-none d-md-block">
                    <button class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-plus-lg"></i> Yeni</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= url('invoices/create', ['dir' => 'satis']) ?>"><i class="bi bi-receipt me-2"></i>Satış Faturası</a></li>
                        <li><a class="dropdown-item" href="<?= url('invoices/create', ['dir' => 'alis']) ?>"><i class="bi bi-bag me-2"></i>Alış Faturası</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('cash/tx', ['type' => 'tahsilat']) ?>"><i class="bi bi-box-arrow-in-down me-2"></i>Tahsilat</a></li>
                        <li><a class="dropdown-item" href="<?= url('cash/tx', ['type' => 'odeme']) ?>"><i class="bi bi-box-arrow-up me-2"></i>Ödeme</a></li>
                        <li><a class="dropdown-item" href="<?= url('cash/tx', ['type' => 'gider']) ?>"><i class="bi bi-cash-stack me-2"></i>Masraf</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('contacts/create') ?>"><i class="bi bi-person-plus me-2"></i>Cari</a></li>
                        <li><a class="dropdown-item" href="<?= url('products/create') ?>"><i class="bi bi-box me-2"></i>Ürün / Hizmet</a></li>
                    </ul>
                </div>
                <button class="btn btn-sm btn-outline-secondary" type="button" id="themeToggle" title="Tema"><i class="bi bi-moon-stars"></i></button>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light user-btn dropdown-toggle" data-bs-toggle="dropdown">
                        <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                        <span class="d-none d-sm-inline"><?= e($user['name']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted"><?= e($user['email']) ?><br><?= Auth::isAdmin() ? 'Yönetici / Mali Müşavir' : 'Kullanıcı' ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('profile') ?>"><i class="bi bi-person me-2"></i>Profilim</a></li>
                        <li>
                            <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?>
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Çıkış Yap</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <?php foreach (flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
                    <?= $f['message'] /* mesajlar sunucuda kaçışlanarak üretilir */ ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
        <footer class="footer">
            <?= e(config('app_name')) ?> · UBL-TR 2.1 uyumlu · <?= $company ? e($company['title']) . ' · VKN/TCKN: ' . e($company['vkn']) : '' ?>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('app.js') ?>"></script>
<?php if (!empty($scripts)) echo $scripts; ?>
</body>
</html>
