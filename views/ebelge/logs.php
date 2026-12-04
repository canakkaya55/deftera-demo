<div class="page-head"><div><h1>e-Belge İşlem Günlüğü</h1><div class="sub">Tüm gönderim, sorgu, iptal ve gelen belge işlemlerinin kaydı</div></div></div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <thead><tr><th>Zaman</th><th>Fatura</th><th>İşlem</th><th>Durum</th><th>Mesaj</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-nowrap small"><?= dt($r['created_at'], true) ?></td>
                    <td><?php if ($r['invoice_id']): ?><a class="mono" href="<?= url('invoices/show', ['id' => $r['invoice_id']]) ?>"><?= e($r['number'] ?: '#' . $r['invoice_id']) ?></a><?php endif; ?></td>
                    <td><?= e($r['action']) ?></td>
                    <td><?= $r['status'] ? badge_status($r['status']) : '' ?></td>
                    <td class="small"><?= nl2br(e($r['message'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5"><div class="empty"><i class="bi bi-journal-text"></i>Kayıt yok</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php partial('partials/pagination', ['pg' => $pg]); ?>
</div>
