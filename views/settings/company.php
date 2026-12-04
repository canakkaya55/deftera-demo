<div class="page-head">
    <div><h1>Firma Ayarları</h1><div class="sub">Faturalarda görünecek firma bilgileri ve numara serileri</div></div>
    <a href="<?= url('settings/ebelge') ?>" class="btn btn-outline-primary"><i class="bi bi-send-check"></i> e-Belge Ayarları</a>
</div>
<form method="post" action="<?= url('settings/save') ?>" class="card">
    <div class="card-body">
        <?= csrf_field() ?>
        <?php partial('partials/company_fields', ['c' => $c]); ?>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button></div>
</form>

<?php if (\App\Core\Auth::isAdmin() && config('demo_mode')): ?>
<div class="card border-danger mt-4" style="max-width:720px">
    <div class="card-body d-flex align-items-center gap-3 flex-wrap">
        <i class="bi bi-arrow-counterclockwise fs-3 text-danger"></i>
        <div class="flex-grow-1"><b>Demo verilerini sıfırla</b><br><small class="text-muted">Tüm veriler silinir ve örnek firmalar, cariler, faturalar yeniden oluşturulur. (Yalnızca demo modunda görünür.)</small></div>
        <form method="post" action="<?= url('settings/reset-demo') ?>" data-confirm="TÜM veriler silinip demo verileri yeniden yüklenecek. Emin misiniz?"><?= csrf_field() ?>
            <button class="btn btn-outline-danger">Sıfırla</button></form>
    </div>
</div>
<?php endif; ?>
