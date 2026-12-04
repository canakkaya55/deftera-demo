<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(config('app_name')) ?></title>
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
    <script>if('serviceWorker' in navigator){addEventListener('load',function(){navigator.serviceWorker.register('<?= base_url() ?>/sw.js',{scope:'<?= base_url() ?>/'}).catch(function(){})})}</script>
</head>
<body class="auth-body">
<?php foreach (flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> auth-flash shadow-sm"><?= $f['message'] ?></div>
<?php endforeach; ?>
<?= $content ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
