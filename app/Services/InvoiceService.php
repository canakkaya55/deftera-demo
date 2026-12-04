<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use RuntimeException;

/**
 * Fatura hesaplama, kaydetme, onaylama, numaralandırma ve stok etkisi.
 */
final class InvoiceService
{
    /**
     * Satırları hesaplar ve fatura toplamlarını döndürür.
     * @param array $lines  [ ['name','quantity','unit_price','discount_rate','vat_rate',...], ... ]
     */
    public static function calculate(array $lines, string $invoiceType = 'SATIS', float $withholdingRate = 0.0): array
    {
        $out = [];
        $t = ['subtotal' => 0.0, 'discount_total' => 0.0, 'line_ext_total' => 0.0, 'vat_total' => 0.0, 'vat_breakdown' => []];
        foreach (array_values($lines) as $i => $l) {
            $qty = (float)$l['quantity'];
            $price = (float)$l['unit_price'];
            $discRate = max(0.0, min(100.0, (float)($l['discount_rate'] ?? 0)));
            $vatRate = $invoiceType === 'ISTISNA' ? 0.0 : (float)($l['vat_rate'] ?? 0);

            $gross = r2($qty * $price);
            $disc = r2($gross * $discRate / 100);
            $net = r2($gross - $disc);
            $vat = r2($net * $vatRate / 100);

            $l['quantity'] = $qty;
            $l['unit_price'] = $price;
            $l['discount_rate'] = $discRate;
            $l['discount_amount'] = $disc;
            $l['vat_rate'] = $vatRate;
            $l['line_total'] = $net;
            $l['vat_amount'] = $vat;
            $l['sort'] = $i + 1;
            $out[] = $l;

            $t['subtotal'] += $gross;
            $t['discount_total'] += $disc;
            $t['line_ext_total'] += $net;
            $t['vat_total'] += $vat;
            $key = (string)(0 + $vatRate);
            $t['vat_breakdown'][$key]['base'] = ($t['vat_breakdown'][$key]['base'] ?? 0) + $net;
            $t['vat_breakdown'][$key]['vat'] = ($t['vat_breakdown'][$key]['vat'] ?? 0) + $vat;
        }
        foreach (['subtotal', 'discount_total', 'line_ext_total', 'vat_total'] as $k) {
            $t[$k] = r2($t[$k]);
        }
        ksort($t['vat_breakdown'], SORT_NUMERIC);
        $t['withholding_total'] = $invoiceType === 'TEVKIFAT' ? r2($t['vat_total'] * $withholdingRate) : 0.0;
        $t['grand_total'] = r2($t['line_ext_total'] + $t['vat_total']);
        $t['payable_total'] = r2($t['grand_total'] - $t['withholding_total']);
        return ['lines' => $out, 'totals' => $t];
    }

    /**
     * Fatura kaydeder (yeni veya mevcut taslak/alış faturası).
     * @return int fatura id
     */
    public static function save(int $companyId, array $h, array $lines, ?int $invoiceId = null, ?int $userId = null): int
    {
        $lines = array_values(array_filter($lines, fn($l) => trim((string)($l['name'] ?? '')) !== '' && (float)($l['quantity'] ?? 0) > 0));
        if (!$lines) {
            throw new RuntimeException('Faturada en az bir geçerli satır olmalıdır.');
        }
        $contact = DB::one('SELECT id FROM contacts WHERE id = ? AND company_id = ?', [(int)$h['contact_id'], $companyId]);
        if (!$contact) {
            throw new RuntimeException('Geçerli bir cari seçmelisiniz.');
        }

        $type = $h['invoice_type'] ?? 'SATIS';
        if (!isset(Codes::INVOICE_TYPES[$type])) {
            $type = 'SATIS';
        }
        $wCode = $type === 'TEVKIFAT' ? (string)($h['withholding_code'] ?? '') : null;
        $wRate = 0.0;
        if ($type === 'TEVKIFAT') {
            if (!isset(Codes::WITHHOLDING[$wCode])) {
                throw new RuntimeException('Tevkifatlı fatura için tevkifat kodu seçmelisiniz.');
            }
            $wRate = Codes::WITHHOLDING[$wCode][1];
        }
        $exCode = null;
        if ($type === 'ISTISNA') {
            $exCode = (string)($h['exemption_code'] ?? '');
            if (!isset(Codes::EXEMPTIONS[$exCode])) {
                throw new RuntimeException('İstisna faturası için istisna sebebi seçmelisiniz.');
            }
        }

        $calc = self::calculate($lines, $type, $wRate);
        $t = $calc['totals'];

        $direction = $h['direction'] === 'alis' ? 'alis' : 'satis';
        $docType = in_array($h['doc_type'] ?? '', ['EFATURA', 'EARSIV', 'KAGIT'], true) ? $h['doc_type'] : 'KAGIT';
        $profile = match ($docType) {
            'EARSIV' => 'EARSIVFATURA',
            'EFATURA' => in_array($h['profile'] ?? '', ['TEMELFATURA', 'TICARIFATURA'], true) ? $h['profile'] : 'TEMELFATURA',
            default => 'TEMELFATURA',
        };

        $issueDate = self::date($h['issue_date'] ?? '') ?? today();
        $data = [
            'contact_id'        => (int)$h['contact_id'],
            'direction'         => $direction,
            'doc_type'          => $docType,
            'profile'           => $profile,
            'invoice_type'      => $type,
            'issue_date'        => $issueDate,
            'issue_time'        => preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string)($h['issue_time'] ?? '')) ? substr($h['issue_time'] . ':00', 0, 8) : date('H:i:s'),
            'due_date'          => self::date($h['due_date'] ?? '') ,
            'currency'          => isset(Codes::CURRENCIES[$h['currency'] ?? '']) ? $h['currency'] : 'TRY',
            'notes'             => mb_substr((string)($h['notes'] ?? ''), 0, 2000),
            'withholding_code'  => $wCode,
            'withholding_rate'  => $wRate,
            'exemption_code'    => $exCode,
            'subtotal'          => $t['subtotal'],
            'discount_total'    => $t['discount_total'],
            'line_ext_total'    => $t['line_ext_total'],
            'vat_total'         => $t['vat_total'],
            'withholding_total' => $t['withholding_total'],
            'grand_total'       => $t['grand_total'],
            'payable_total'     => $t['payable_total'],
            'updated_at'        => now(),
        ];

        return DB::tx(function () use ($companyId, $invoiceId, $data, $calc, $direction, $h, $userId) {
            if ($invoiceId) {
                $existing = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
                if (!$existing) {
                    throw new RuntimeException('Fatura bulunamadı.');
                }
                if (!self::isEditable($existing)) {
                    throw new RuntimeException('Onaylanmış / gönderilmiş satış faturası düzenlenemez.');
                }
                if ($existing['status'] === 'ONAYLI') {
                    self::applyStock($invoiceId, -1); // eski stok etkisini geri al
                }
                if ($direction === 'alis') {
                    $data['number'] = mb_substr(trim((string)($h['number'] ?? '')), 0, 30) ?: null;
                }
                DB::update('invoices', $data, 'id = ?', [$invoiceId]);
                DB::exec('DELETE FROM invoice_lines WHERE invoice_id = ?', [$invoiceId]);
                $id = $invoiceId;
                $status = $existing['status'];
            } else {
                $data['company_id'] = $companyId;
                $data['uuid'] = $h['uuid'] ?? uuid_v4();
                $data['source'] = $h['source'] ?? 'MANUEL';
                $data['created_by'] = $userId;
                $data['created_at'] = now();
                // Alış faturaları direkt onaylı kaydedilir (tedarikçi numarası ile)
                if ($direction === 'alis') {
                    $data['status'] = 'ONAYLI';
                    $data['number'] = mb_substr(trim((string)($h['number'] ?? '')), 0, 30) ?: null;
                    $data['ebelge_status'] = $h['ebelge_status'] ?? null;
                } else {
                    $data['status'] = 'TASLAK';
                }
                $id = DB::insert('invoices', $data);
                $status = $data['status'];
            }

            foreach ($calc['lines'] as $l) {
                $pid = !empty($l['product_id']) ? (int)DB::val('SELECT id FROM products WHERE id = ? AND company_id = ?', [(int)$l['product_id'], $companyId]) : null;
                DB::insert('invoice_lines', [
                    'invoice_id'      => $id,
                    'product_id'      => $pid ?: null,
                    'name'            => mb_substr(trim((string)$l['name']), 0, 300),
                    'quantity'        => $l['quantity'],
                    'unit_code'       => isset(Codes::UNITS[$l['unit_code'] ?? '']) ? $l['unit_code'] : 'C62',
                    'unit_price'      => $l['unit_price'],
                    'discount_rate'   => $l['discount_rate'],
                    'discount_amount' => $l['discount_amount'],
                    'vat_rate'        => $l['vat_rate'],
                    'line_total'      => $l['line_total'],
                    'vat_amount'      => $l['vat_amount'],
                    'sort'            => $l['sort'],
                ]);
            }
            if ($status === 'ONAYLI') {
                self::applyStock($id, 1);
            }
            return $id;
        });
    }

    public static function isEditable(array $inv): bool
    {
        if ($inv['direction'] === 'alis') {
            return $inv['status'] !== 'IPTAL';
        }
        return $inv['status'] === 'TASLAK';
    }

    /** Satış faturasını onaylar: GİB formatında numara verir, stoktan düşer */
    public static function approve(int $companyId, int $invoiceId): string
    {
        return DB::tx(function () use ($companyId, $invoiceId) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
            if (!$inv || $inv['direction'] !== 'satis' || $inv['status'] !== 'TASLAK') {
                throw new RuntimeException('Yalnızca taslak satış faturaları onaylanabilir.');
            }
            $company = DB::one('SELECT * FROM companies WHERE id = ?', [$companyId]);
            $prefix = match ($inv['doc_type']) {
                'EFATURA' => $company['efatura_prefix'],
                'EARSIV' => $company['earsiv_prefix'],
                default => $company['paper_prefix'],
            };
            $number = self::nextNumber($companyId, $prefix, (int)substr($inv['issue_date'], 0, 4));
            $ebStatus = in_array($inv['doc_type'], ['EFATURA', 'EARSIV'], true) ? 'KUYRUKTA' : null;
            DB::update('invoices', ['status' => 'ONAYLI', 'number' => $number, 'ebelge_status' => $ebStatus, 'updated_at' => now()], 'id = ?', [$invoiceId]);
            self::applyStock($invoiceId, 1);
            return $number;
        });
    }

    /** Faturayı iptal eder, stok etkisini geri alır */
    public static function cancel(int $companyId, int $invoiceId): void
    {
        DB::tx(function () use ($companyId, $invoiceId) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
            if (!$inv || $inv['status'] === 'IPTAL') {
                throw new RuntimeException('Fatura iptal edilemez.');
            }
            if ($inv['doc_type'] === 'EFATURA' && $inv['direction'] === 'satis' && in_array($inv['ebelge_status'], ['GONDERILDI', 'BASARILI', 'KABUL'], true)) {
                throw new RuntimeException('Alıcıya ulaşmış e-Fatura sistemden iptal edilemez. GİB İptal Portalı üzerinden itiraz/iptal sürecini başlatın veya iade faturası düzenleyin.');
            }
            if ($inv['status'] === 'ONAYLI') {
                self::applyStock($invoiceId, -1);
            }
            DB::update('invoices', ['status' => 'IPTAL', 'updated_at' => now()], 'id = ?', [$invoiceId]);
        });
    }

    /** GİB numara formatı: 3 karakter seri + 4 hane yıl + 9 hane sıra = 16 karakter */
    public static function nextNumber(int $companyId, string $prefix, int $year): string
    {
        $prefix = strtoupper(substr($prefix, 0, 3));
        $last = DB::val('SELECT last_no FROM number_series WHERE company_id = ? AND prefix = ? AND year = ?', [$companyId, $prefix, $year]);
        if ($last === null) {
            DB::insert('number_series', ['company_id' => $companyId, 'prefix' => $prefix, 'year' => $year, 'last_no' => 1]);
            $next = 1;
        } else {
            $next = (int)$last + 1;
            DB::exec('UPDATE number_series SET last_no = ? WHERE company_id = ? AND prefix = ? AND year = ? AND last_no = ?', [$next, $companyId, $prefix, $year, (int)$last]);
        }
        return $prefix . $year . str_pad((string)$next, 9, '0', STR_PAD_LEFT);
    }

    /**
     * Stok etkisi. Satış: stok düşer, alış: stok artar. İade faturası ters yönde çalışır.
     * $sign = 1 uygula, -1 geri al
     */
    public static function applyStock(int $invoiceId, int $sign): void
    {
        $inv = DB::one('SELECT direction, invoice_type FROM invoices WHERE id = ?', [$invoiceId]);
        if (!$inv) {
            return;
        }
        $dir = $inv['direction'] === 'satis' ? -1 : 1;
        if ($inv['invoice_type'] === 'IADE') {
            $dir *= -1;
        }
        $lines = DB::all('SELECT l.product_id, l.quantity FROM invoice_lines l JOIN products p ON p.id = l.product_id WHERE l.invoice_id = ? AND p.track_stock = 1', [$invoiceId]);
        foreach ($lines as $l) {
            DB::exec('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?', [$sign * $dir * (float)$l['quantity'], $l['product_id']]);
        }
    }

    public static function lines(int $invoiceId): array
    {
        return DB::all('SELECT * FROM invoice_lines WHERE invoice_id = ? ORDER BY sort, id', [$invoiceId]);
    }

    private static function date(?string $v): ?string
    {
        $v = trim((string)$v);
        if ($v === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $v) ?: \DateTime::createFromFormat('d.m.Y', $v);
        return $d ? $d->format('Y-m-d') : null;
    }
}
