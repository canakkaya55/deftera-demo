<div class="page-head"><h1>Profilim</h1></div>
<div class="card" style="max-width:640px">
    <form method="post" action="<?= url('profile') ?>" class="card-body">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label">Ad Soyad</label>
            <input name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">E-posta</label>
            <input class="form-control" value="<?= e($user['email']) ?>" disabled>
        </div>
        <hr>
        <h6 class="mb-3">Şifre Değiştir <small class="text-muted fw-normal">(değiştirmek istemiyorsanız boş bırakın)</small></h6>
        <div class="row g-3">
            <div class="col-md-12"><label class="form-label">Mevcut Şifre</label><input type="password" name="current_password" class="form-control" autocomplete="current-password"></div>
            <div class="col-md-6"><label class="form-label">Yeni Şifre</label><input type="password" name="new_password" class="form-control" minlength="8" autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label">Yeni Şifre (Tekrar)</label><input type="password" name="new_password_confirmation" class="form-control" minlength="8" autocomplete="new-password"></div>
        </div>
        <button class="btn btn-primary mt-4"><i class="bi bi-check2"></i> Kaydet</button>
    </form>
</div>
