<div class="page-head"><div><h1>İşlem Geçmişi</h1><div class="sub">Kullanıcı hareketleri (denetim izi)</div></div></div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <thead><tr><th>Zaman</th><th>Kullanıcı</th><th>Firma</th><th>İşlem</th><th>Detay</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td class="small text-nowrap"><?= dt($r['created_at'], true) ?></td><td><?= e($r['user_name']) ?></td><td class="small"><?= e($r['company']) ?></td><td><?= e($r['action']) ?></td><td class="small text-muted"><?= e($r['details']) ?></td><td class="small mono"><?= e($r['ip']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6"><div class="empty"><i class="bi bi-clock-history"></i>Kayıt yok</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>
