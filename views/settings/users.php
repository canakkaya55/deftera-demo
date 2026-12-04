<?php $titles = array_column($companies, 'title', 'id'); $e = $edit ?? []; ?>
<div class="page-head"><div><h1>Kullanıcılar</h1><div class="sub">Personel ve mükellef kullanıcılarını yönetin, firma yetkisi verin</div></div></div>
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Ad</th><th>E-posta</th><th>Rol</th><th>Firmalar</th><th>Son Giriş</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr class="<?= $u['is_active'] ? '' : 'text-muted' ?>">
                            <td><b><?= e($u['name']) ?></b> <?= $u['is_active'] ? '' : '<span class="badge text-bg-secondary">Pasif</span>' ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= $u['role'] === 'admin' ? '<span class="badge text-bg-primary">Yönetici</span>' : '<span class="badge text-bg-light border">Kullanıcı</span>' ?></td>
                            <td class="small"><?= $u['role'] === 'admin' ? '<i>Tümü</i>' : (e(implode(', ', array_map(fn($id) => $titles[$id] ?? '#' . $id, $map[$u['id']] ?? []))) ?: '-') ?></td>
                            <td class="small"><?= dt($u['last_login_at'], true) ?></td>
                            <td><a href="<?= url('users', ['id' => $u['id']]) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <form method="post" action="<?= url('users/save') ?>" class="card">
            <div class="card-header"><?= $e ? 'Kullanıcı Düzenle' : 'Yeni Kullanıcı' ?></div>
            <div class="card-body">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($e['id'] ?? 0) ?>">
                <div class="mb-2"><label class="form-label">Ad Soyad</label><input name="name" class="form-control" value="<?= e($e['name'] ?? '') ?>" required></div>
                <div class="mb-2"><label class="form-label">E-posta</label><input type="email" name="email" class="form-control" value="<?= e($e['email'] ?? '') ?>" required></div>
                <div class="mb-2"><label class="form-label">Şifre <?= $e ? '<small class="text-muted">(değişmeyecekse boş)</small>' : '' ?></label><input type="password" name="password" class="form-control" minlength="8" <?= $e ? '' : 'required' ?> autocomplete="new-password"></div>
                <div class="mb-2"><label class="form-label">Rol</label>
                    <select name="role" class="form-select"><option value="user" <?= selected($e['role'] ?? 'user', 'user') ?>>Kullanıcı (atanan firmalar)</option><option value="admin" <?= selected($e['role'] ?? '', 'admin') ?>>Yönetici / Mali Müşavir (tüm firmalar)</option></select></div>
                <div class="mb-2"><label class="form-label">Yetkili Olduğu Firmalar</label>
                    <div class="border rounded p-2" style="max-height:180px;overflow:auto">
                        <?php foreach ($companies as $co): ?>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="companies[]" value="<?= (int)$co['id'] ?>" id="co<?= (int)$co['id'] ?>" <?= checked(in_array((int)$co['id'], $map[$e['id'] ?? 0] ?? [], true)) ?>>
                                <label class="form-check-label small" for="co<?= (int)$co['id'] ?>"><?= e($co['title']) ?></label></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ua" <?= checked($e['is_active'] ?? 1) ?>><label class="form-check-label" for="ua">Aktif</label></div>
            </div>
            <div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check2"></i> Kaydet</button><?php if ($e): ?><a href="<?= url('users') ?>" class="btn btn-link">Yeni kullanıcı</a><?php endif; ?></div>
        </form>
    </div>
</div>
