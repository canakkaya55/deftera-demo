<div class="page-head">
    <div><h1>e-Belge Ayarları</h1><div class="sub">e-Fatura / e-Arşiv mükellefiyeti ve özel entegratör bağlantısı</div></div>
    <a href="<?= url('settings') ?>" class="btn btn-outline-secondary"><i class="bi bi-building"></i> Firma Ayarları</a>
</div>
<div class="row g-3">
    <div class="col-xl-7">
        <form method="post" action="<?= url('settings/ebelge-save') ?>" class="card">
            <div class="card-body">
                <?= csrf_field() ?>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_efatura_user" value="1" id="isE" <?= checked($c['is_efatura_user']) ?>>
                    <label class="form-check-label" for="isE"><b>Firma e-Fatura / e-Arşiv mükellefidir</b></label>
                </div>
                <div class="mb-3"><label class="form-label">Gönderici Birim / Posta Kutusu Etiketi</label>
                    <input name="efatura_alias" class="form-control mono" value="<?= e($c['efatura_alias']) ?>" placeholder="urn:mail:defaultgb@firma.com"></div>
                <hr>
                <div class="mb-3"><label class="form-label">Özel Entegratör</label>
                    <select name="ebelge_provider" class="form-select">
                        <?php foreach ($providers as $k => $l): ?><option value="<?= e($k) ?>" <?= selected($c['ebelge_provider'], $k) ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select>
                    <div class="form-text">Demo entegratör gerçek gönderim yapmaz; tüm akışı (gönderim, zarf, kabul/red, gelen fatura) simüle eder.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Entegratör Kullanıcı Adı</label><input name="ebelge_username" class="form-control" value="<?= e($c['ebelge_username']) ?>" autocomplete="off"></div>
                    <div class="col-md-6"><label class="form-label">Entegratör Şifresi</label><input type="password" name="ebelge_password" class="form-control" placeholder="<?= $c['ebelge_password'] ? '•••••••• (kayıtlı)' : '' ?>" autocomplete="new-password">
                        <div class="form-text">Şifre veritabanında AES-256 ile şifreli saklanır.</div></div>
                </div>
                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" name="ebelge_test_mode" value="1" id="tm" <?= checked($c['ebelge_test_mode']) ?>>
                    <label class="form-check-label" for="tm">Test ortamı</label>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button>
            </div>
        </form>
        <form method="post" action="<?= url('settings/ebelge-test') ?>" class="mt-2"><?= csrf_field() ?>
            <button class="btn btn-outline-secondary"><i class="bi bi-plug"></i> Bağlantıyı Test Et</button></form>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header">Desteklenen e-Belge Süreçleri</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> UBL-TR 2.1 (TR1.2) e-Fatura XML üretimi — Temel / Ticari senaryo</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> e-Arşiv fatura oluşturma, raporlama ve iptal</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> Satış, İade, Tevkifatlı, İstisna fatura tipleri</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> GİB formatında fatura numaralandırma + ETTN (UUID)</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> e-Fatura kayıtlı kullanıcı (mükellef) sorgusu, PK etiketi</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> Gönderim öncesi şematron benzeri doğrulama</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> Durum sorgulama, ticari faturada kabul / red takibi</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> Gelen e-Fatura XML içe aktarma → alış faturası + cari + stok</li>
                <li class="list-group-item"><i class="bi bi-check2 text-success me-1"></i> Karekodlu (QR) fatura görüntüleme / PDF</li>
                <li class="list-group-item"><i class="bi bi-plug text-primary me-1"></i> Entegratör adaptörü: <span class="mono">ProviderInterface</span> ile her özel entegratöre bağlanabilir</li>
            </ul>
        </div>
    </div>
</div>
