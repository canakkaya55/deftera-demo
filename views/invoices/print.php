<?php
use App\Services\Codes;
use App\Services\EBelge\UblBuilder;

$cur = $inv['currency'];
$docTitle = ['EFATURA' => 'e-FATURA', 'EARSIV' => 'e-ARŞİV FATURA', 'KAGIT' => 'FATURA'][$inv['doc_type']] ?? 'FATURA';
$vatBreak = [];
foreach ($lines as $l) {
    $k = (string)(0 + (float)$l['vat_rate']);
    $vatBreak[$k] = ($vatBreak[$k] ?? 0) + (float)$l['vat_amount'];
}
ksort($vatBreak, SORT_NUMERIC);
$qr = [
    'vkntckn' => $seller['vkn'], 'avkntckn' => $buyer['vkn'], 'senaryo' => $inv['profile'], 'tip' => $inv['invoice_type'],
    'tarih' => $inv['issue_date'], 'no' => $inv['number'], 'ettn' => strtolower($inv['uuid']), 'parabirimi' => $cur,
    'malhizmettoplam' => number_format((float)$inv['line_ext_total'], 2, '.', ''),
    'vergidahil' => number_format((float)$inv['grand_total'], 2, '.', ''), 'odenecek' => number_format((float)$inv['payable_total'], 2, '.', ''),
];
foreach ($vatBreak as $r => $amt) {
    $qr['hesaplanankdv(' . $r . ')'] = number_format($amt, 2, '.', '');
}
?><!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title><?= e($docTitle . ' ' . ($inv['number'] ?: 'TASLAK')) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; font-size: 11px; color: #111; background: #e5e7eb; margin: 0; }
        .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm; position: relative; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
        .toolbar { text-align: center; padding: 10px; }
        .toolbar button { padding: 8px 18px; font-size: 14px; border: 0; border-radius: 6px; background: #2563eb; color: #fff; cursor: pointer; margin: 0 4px; }
        .toolbar button.sec { background: #6b7280; }
        .head { display: grid; grid-template-columns: 1fr 160px 1fr; gap: 10px; align-items: start; border-bottom: 2px solid #111; padding-bottom: 8px; }
        .party b.t { font-size: 13px; display: block; margin-bottom: 3px; }
        .center { text-align: center; }
        .doc-title { font-size: 18px; font-weight: 800; letter-spacing: 1px; margin-top: 6px; }
        .gib { display: inline-block; border: 2px solid #b91c1c; color: #b91c1c; border-radius: 50%; width: 70px; height: 70px; line-height: 66px; font-weight: 800; font-size: 14px; }
        #qr { display: flex; justify-content: flex-end; }
        .mid { display: grid; grid-template-columns: 1fr 280px; gap: 12px; margin-top: 12px; }
        .box { border: 1px solid #999; padding: 8px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { border: 1px solid #999; padding: 3px 6px; }
        .info td:first-child { font-weight: 700; width: 45%; background: #f3f4f6; }
        .lines { margin-top: 12px; }
        .lines th { background: #e5e7eb; border: 1px solid #777; padding: 5px; font-size: 10px; }
        .lines td { border: 1px solid #999; padding: 4px 5px; }
        .r { text-align: right; white-space: nowrap; }
        .totals { width: 330px; margin-left: auto; margin-top: 10px; }
        .totals td { border: 1px solid #999; padding: 4px 6px; }
        .totals td:first-child { font-weight: 700; background: #f3f4f6; }
        .totals tr.grand td { font-size: 13px; font-weight: 800; }
        .note { margin-top: 12px; border: 1px solid #999; padding: 8px; min-height: 40px; }
        .draft { position: absolute; top: 40%; left: 15%; font-size: 90px; color: rgba(220,38,38,.12); transform: rotate(-30deg); font-weight: 900; pointer-events: none; }
        .foot { margin-top: 14px; font-size: 9.5px; color: #555; }
        @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; box-shadow: none; width: auto; min-height: auto; padding: 0; } @page { size: A4; margin: 10mm; } }
    </style>
</head>
<body>
<div class="toolbar">
    <button onclick="window.print()">Yazdır / PDF Kaydet</button>
    <button class="sec" onclick="window.close()">Kapat</button>
</div>
<div class="page">
    <?php if ($inv['status'] !== 'ONAYLI'): ?><div class="draft"><?= $inv['status'] === 'IPTAL' ? 'İPTAL' : 'TASLAK' ?></div><?php endif; ?>
    <div class="head">
        <div class="party">
            <b class="t"><?= e($seller['title']) ?></b>
            <?= e($seller['address']) ?><br><?= e(trim($seller['district'] . ' / ' . $seller['city'], ' /')) ?><br>
            <?php if ($seller['phone']): ?>Tel: <?= e($seller['phone']) ?><br><?php endif; ?>
            <?php if ($seller['email']): ?>E-Posta: <?= e($seller['email']) ?><br><?php endif; ?>
            <?php if (!empty($seller['website'])): ?>Web: <?= e($seller['website']) ?><br><?php endif; ?>
            Vergi Dairesi: <?= e($seller['tax_office']) ?><br>
            <?= strlen((string)$seller['vkn']) === 11 ? 'TCKN' : 'VKN' ?>: <?= e($seller['vkn']) ?>
            <?php if (!empty($seller['mersis'])): ?><br>MERSİS No: <?= e($seller['mersis']) ?><?php endif; ?>
        </div>
        <div class="center">
            <?php if ($inv['doc_type'] !== 'KAGIT'): ?><div class="gib">GİB</div><?php endif; ?>
            <div class="doc-title"><?= e($docTitle) ?></div>
        </div>
        <div id="qr"></div>
    </div>

    <div class="mid">
        <div class="box party">
            <div style="font-weight:700;border-bottom:1px solid #ccc;margin-bottom:4px">SAYIN</div>
            <b class="t"><?= e($buyer['title']) ?></b>
            <?= e($buyer['address']) ?><br><?= e(trim($buyer['district'] . ' / ' . $buyer['city'], ' /')) ?><br>
            <?php if ($buyer['email']): ?>E-Posta: <?= e($buyer['email']) ?><br><?php endif; ?>
            <?php if ($buyer['phone']): ?>Tel: <?= e($buyer['phone']) ?><br><?php endif; ?>
            <?php if ($buyer['tax_office']): ?>Vergi Dairesi: <?= e($buyer['tax_office']) ?><br><?php endif; ?>
            <?= strlen((string)$buyer['vkn']) === 11 ? 'TCKN' : 'VKN' ?>: <?= e($buyer['vkn']) ?>
        </div>
        <table class="info">
            <tr><td>Özelleştirme No</td><td>TR1.2</td></tr>
            <tr><td>Senaryo</td><td><?= e($inv['profile']) ?></td></tr>
            <tr><td>Fatura Tipi</td><td><?= e($inv['invoice_type']) ?></td></tr>
            <tr><td>Fatura No</td><td><?= e($inv['number'] ?: '-') ?></td></tr>
            <tr><td>Fatura Tarihi</td><td><?= dt($inv['issue_date']) ?> <?= e(substr($inv['issue_time'], 0, 5)) ?></td></tr>
            <?php if ($inv['due_date']): ?><tr><td>Son Ödeme Tarihi</td><td><?= dt($inv['due_date']) ?></td></tr><?php endif; ?>
        </table>
    </div>
    <div style="margin-top:6px"><b>ETTN:</b> <?= e(strtolower($inv['uuid'])) ?></div>

    <table class="lines">
        <thead><tr><th>Sıra</th><th>Mal / Hizmet</th><th>Miktar</th><th>Birim Fiyat</th><th>İskonto</th><th>KDV Oranı</th><th>KDV Tutarı</th><th>Mal Hizmet Tutarı</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $i => $l): ?>
            <tr>
                <td class="r"><?= $i + 1 ?></td>
                <td><?= e($l['name']) ?></td>
                <td class="r"><?= num($l['quantity'], 4) ?> <?= e(unit_label($l['unit_code'])) ?></td>
                <td class="r"><?= number_format((float)$l['unit_price'], 2, ',', '.') ?> <?= e($cur) ?></td>
                <td class="r"><?= (float)$l['discount_amount'] ? '%' . num($l['discount_rate']) . ' (' . num($l['discount_amount']) . ')' : '-' ?></td>
                <td class="r">%<?= num($l['vat_rate'], 0) ?></td>
                <td class="r"><?= num($l['vat_amount']) ?> <?= e($cur) ?></td>
                <td class="r"><?= num($l['line_total']) ?> <?= e($cur) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Mal Hizmet Toplam Tutarı</td><td class="r"><?= money($inv['subtotal'], $cur) ?></td></tr>
        <tr><td>Toplam İskonto</td><td class="r"><?= money($inv['discount_total'], $cur) ?></td></tr>
        <?php foreach ($vatBreak as $r => $amt): ?>
            <tr><td>Hesaplanan KDV (%<?= e($r) ?>)</td><td class="r"><?= money($amt, $cur) ?></td></tr>
        <?php endforeach; ?>
        <?php if ((float)$inv['withholding_total']): ?>
            <tr><td>KDV Tevkifatı (<?= e($inv['withholding_code']) ?> - <?= num($inv['withholding_rate'] * 10, 0) ?>/10)</td><td class="r"><?= money($inv['withholding_total'], $cur) ?></td></tr>
        <?php endif; ?>
        <tr><td>Vergiler Dahil Toplam Tutar</td><td class="r"><?= money($inv['grand_total'], $cur) ?></td></tr>
        <tr class="grand"><td>Ödenecek Tutar</td><td class="r"><?= money($inv['payable_total'], $cur) ?></td></tr>
    </table>

    <div class="note">
        <b>Not:</b> Yalnız <?= e(UblBuilder::amountInWords((float)$inv['payable_total'], $cur)) ?><br>
        <?php if ($inv['invoice_type'] === 'ISTISNA'): ?>İstisna Sebebi: <?= e($inv['exemption_code'] . ' - ' . (Codes::EXEMPTIONS[$inv['exemption_code']] ?? '')) ?><br><?php endif; ?>
        <?= nl2br(e($inv['notes'])) ?>
        <?php if (!empty($seller['iban'])): ?><br>IBAN: <?= e($seller['iban']) ?><?php endif; ?>
    </div>
    <div class="foot">
        <?php if ($inv['doc_type'] === 'EARSIV'): ?>Bu fatura 509 Sıra No'lu VUK Genel Tebliği kapsamında e-Arşiv olarak düzenlenmiştir. e-Arşiv izni kapsamında elektronik ortamda iletilmiştir.<?php endif; ?>
        <?php if ($inv['doc_type'] === 'EFATURA'): ?>Bu belge e-Fatura olarak düzenlenmiştir; asıl belge UBL-TR XML formatındadır.<?php endif; ?>
    </div>
</div>
<?php if ($inv['doc_type'] !== 'KAGIT' && $inv['number']): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    try { new QRCode(document.getElementById('qr'), { text: <?= json_encode(json_encode($qr, JSON_UNESCAPED_UNICODE), JSON_HEX_TAG) ?>, width: 110, height: 110, correctLevel: QRCode.CorrectLevel.M }); } catch (e) {}
</script>
<?php endif; ?>
</body>
</html>
