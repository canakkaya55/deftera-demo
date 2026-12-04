<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <div class="sub">Excel (.xlsx) veya CSV dosyanızdaki satırlardan tek seferde çok sayıda satış faturası oluşturun. WhatsApp/e-ticaret siparişlerinizi Excel'e girip buradan toplu faturalayabilirsiniz.</div>
    </div>
    <a href="<?= url('invoices', ['dir' => 'satis']) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Faturalar</a>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Dosya Yükle</div>
            <form class="card-body" method="post" action="<?= url('invoices/import-run') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <label class="form-label fw-semibold">Excel / CSV dosyası</label>
                <input type="file" name="file" class="form-control mb-3" accept=".xlsx,.csv,.txt,text/csv" required>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="auto_create" value="1" id="ac" checked>
                    <label class="form-check-label" for="ac">Bulunamayan carileri otomatik oluştur</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="approve" value="1" id="ap">
                    <label class="form-check-label" for="ap">Faturaları oluşturduktan sonra <b>onayla</b> (işaretlenmezse taslak kalır)</label>
                </div>

                <button class="btn btn-success w-100"><i class="bi bi-box-arrow-in-down"></i> İçe Aktar ve Fatura Oluştur</button>
                <a href="<?= url('invoices/import-template') ?>" class="btn btn-outline-primary w-100 mt-2"><i class="bi bi-download"></i> Örnek Şablonu İndir (CSV)</a>
            </form>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-1"></i> Nasıl Çalışır?</div>
            <div class="card-body">
                <ul class="mb-3">
                    <li><b>Her satır</b> bir fatura kalemidir. Aynı <b>Grup</b> değerine sahip satırlar <b>tek faturada</b> birleşir (çok kalemli fatura).</li>
                    <li>Grup boşsa her satır ayrı tek-kalemli fatura olur.</li>
                    <li>Cari, <b>VKN/TCKN</b> veya ünvandan bulunur; yoksa otomatik açılır.</li>
                    <li>Belge türü otomatik seçilir: alıcı e-Fatura mükellefi ise <b>e-Fatura</b>, değilse firmanız e-mükellef ise <b>e-Arşiv</b>, aksi halde <b>kağıt</b>.</li>
                    <li>Faturalar önce <b>taslak</b> oluşturulur; dilerseniz otomatik onaylatabilirsiniz. e-Belge gönderimi normal akışta (Faturalar &gt; e-Belge) yapılır.</li>
                </ul>

                <div class="fw-semibold mb-2">Kabul edilen sütun başlıkları</div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-2">
                        <thead class="table-light"><tr><?php foreach ($headers as $h): ?><th class="small text-nowrap"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
                        <tbody>
                        <?php foreach (\App\Services\BulkInvoiceImporter::TEMPLATE_SAMPLES as $row): ?>
                            <tr><?php foreach ($row as $c): ?><td class="small text-nowrap"><?= e($c) ?></td><?php endforeach; ?></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0">
                    Sütun adları esnektir (ör. "Müşteri", "Ünvan", "Vergi No", "Fiyat" de tanınır). Zorunlu alanlar: <b>Ürün/Hizmet</b>, <b>Miktar</b>, <b>Birim Fiyat</b> ve bir cari tanımı (<b>VKN/TCKN</b> ya da <b>Ünvan</b>). KDV boşsa %20 varsayılır. Fatura tarihi boşsa bugünün tarihi kullanılır. En fazla 5.000 satır.
                </p>
            </div>
        </div>
    </div>
</div>
