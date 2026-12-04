<div class="auth-wrap">
    <div class="auth-hero d-none d-lg-flex">
        <div>
            <div class="brand-lg"><span class="brand-logo"><i class="bi bi-calculator"></i></span> <?= e(config('app_name')) ?></div>
            <h1>İşletmeler ve mali müşavirler için<br><span>bulut ön muhasebe</span></h1>
            <ul class="hero-list">
                <li><i class="bi bi-check2-circle"></i> e-Fatura &amp; e-Arşiv (UBL-TR 2.1) oluşturma ve gönderim</li>
                <li><i class="bi bi-check2-circle"></i> Gelen e-Faturaları otomatik alış faturasına dönüştürme</li>
                <li><i class="bi bi-check2-circle"></i> Çoklu firma (mükellef) yönetimi tek panelde</li>
                <li><i class="bi bi-check2-circle"></i> Cari, stok, kasa/banka, KDV ve gelir-gider raporları</li>
            </ul>
        </div>
    </div>
    <div class="auth-form">
        <form method="post" action="<?= url('login') ?>" class="auth-card" autocomplete="on">
            <?= csrf_field() ?>
            <div class="d-lg-none brand-lg mb-3"><span class="brand-logo"><i class="bi bi-calculator"></i></span> <?= e(config('app_name')) ?></div>
            <h2 class="h4 mb-1">Hoş geldiniz</h2>
            <p class="text-muted mb-4">Hesabınıza giriş yapın</p>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">E-posta</label>
                <input type="email" name="email" class="form-control form-control-lg" value="<?= e($email) ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label">Şifre</label>
                <input type="password" name="password" class="form-control form-control-lg" required>
            </div>
            <button class="btn btn-primary btn-lg w-100">Giriş Yap</button>

            <?php if (config('demo_mode')): ?>
                <div class="demo-box mt-4">
                    <div class="fw-semibold mb-2"><i class="bi bi-info-circle"></i> Demo hesapları</div>
                    <button type="button" class="btn btn-sm btn-outline-primary w-100 mb-2 text-start" onclick="fillDemo('admin@deftera.com')">
                        <b>Mali Müşavir (Yönetici)</b><br><small>admin@deftera.com · <?= e(\App\Services\DemoSeeder::DEMO_PASSWORD) ?></small>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100 text-start" onclick="fillDemo('kullanici@deftera.com')">
                        <b>Firma Kullanıcısı</b><br><small>kullanici@deftera.com · <?= e(\App\Services\DemoSeeder::DEMO_PASSWORD) ?></small>
                    </button>
                </div>
                <script>
                    function fillDemo(mail) {
                        document.querySelector('[name=email]').value = mail;
                        document.querySelector('[name=password]').value = <?= json_encode(\App\Services\DemoSeeder::DEMO_PASSWORD) ?>;
                    }
                </script>
            <?php endif; ?>
        </form>
    </div>
</div>
