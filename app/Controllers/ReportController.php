<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\Ledger;

final class ReportController
{
    private const MONTHS = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    private function year(): int
    {
        $y = input_int('year', (int)date('Y'));
        return ($y < 2000 || $y > 2100) ? (int)date('Y') : $y;
    }

    private function range(): array
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('from', '')) ? input('from') : date('Y-01-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('to', '')) ? input('to') : today();
        return [$from, $to];
    }

    public function index(): void
    {
        Auth::requireCompany();
        view('reports/index', ['title' => 'Raporlar']);
    }

    /** KDV özet raporu (beyanname hazırlığı) */
    public function vat(): void
    {
        $cid = Auth::requireCompany();
        $year = $this->year();
        $rows = DB::all(
            "SELECT SUBSTR(issue_date, 6, 2) AS m, direction,
                    SUM(line_ext_total) AS base, SUM(vat_total) AS vat, SUM(withholding_total) AS wh
             FROM invoices WHERE company_id = ? AND status = 'ONAYLI' AND issue_date BETWEEN ? AND ?
             GROUP BY SUBSTR(issue_date, 6, 2), direction",
            [$cid, "$year-01-01", "$year-12-31"]
        );
        $rates = DB::all(
            "SELECT i.direction, l.vat_rate, SUM(l.line_total) AS base, SUM(l.vat_amount) AS vat
             FROM invoice_lines l JOIN invoices i ON i.id = l.invoice_id
             WHERE i.company_id = ? AND i.status = 'ONAYLI' AND i.issue_date BETWEEN ? AND ?
             GROUP BY i.direction, l.vat_rate ORDER BY l.vat_rate",
            [$cid, "$year-01-01", "$year-12-31"]
        );
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[sprintf('%02d', $m)] = ['name' => self::MONTHS[$m - 1], 'sale_base' => 0, 'sale_vat' => 0, 'wh' => 0, 'buy_base' => 0, 'buy_vat' => 0];
        }
        foreach ($rows as $r) {
            if ($r['direction'] === 'satis') {
                $months[$r['m']]['sale_base'] = (float)$r['base'];
                $months[$r['m']]['sale_vat'] = (float)$r['vat'];
                $months[$r['m']]['wh'] = (float)$r['wh'];
            } else {
                $months[$r['m']]['buy_base'] = (float)$r['base'];
                $months[$r['m']]['buy_vat'] = (float)$r['vat'];
            }
        }
        $carry = 0.0;
        foreach ($months as &$mo) {
            $net = $mo['sale_vat'] - $mo['wh'] - $mo['buy_vat'] - $carry;
            $mo['payable'] = max(0, r2($net));
            $mo['carry'] = $net < 0 ? r2(-$net) : 0.0;
            $carry = $mo['carry'];
        }
        unset($mo);
        if (input('export') === 'csv') {
            csv_download("kdv-raporu-$year.csv", ['Ay', 'Satış Matrahı', 'Hesaplanan KDV', 'Tevkif Edilen', 'Alış Matrahı', 'İndirilecek KDV', 'Ödenecek KDV', 'Devreden KDV'],
                array_map(fn($m) => [$m['name'], num($m['sale_base']), num($m['sale_vat']), num($m['wh']), num($m['buy_base']), num($m['buy_vat']), num($m['payable']), num($m['carry'])], array_values($months)));
        }
        view('reports/vat', ['title' => "KDV Raporu $year", 'year' => $year, 'months' => $months, 'rates' => $rates]);
    }

    /** Cari bakiye listesi (alacak / borç) */
    public function balances(): void
    {
        $cid = Auth::requireCompany();
        $bal = Ledger::contactBalances($cid);
        $contacts = DB::all('SELECT id, title, type, vkn_tckn, phone, city FROM contacts WHERE company_id = ? ORDER BY title', [$cid]);
        $filter = (string)input('f', 'nonzero');
        $rows = [];
        foreach ($contacts as $c) {
            $b = $bal[$c['id']] ?? ['borc' => 0, 'alacak' => 0, 'bakiye' => 0];
            if ($filter === 'nonzero' && abs($b['bakiye']) < 0.01) {
                continue;
            }
            if ($filter === 'receivable' && $b['bakiye'] <= 0.009) {
                continue;
            }
            if ($filter === 'payable' && $b['bakiye'] >= -0.009) {
                continue;
            }
            $rows[] = $c + $b;
        }
        usort($rows, fn($a, $b) => abs($b['bakiye']) <=> abs($a['bakiye']));
        if (input('export') === 'csv') {
            csv_download('cari-bakiyeler.csv', ['Cari', 'VKN/TCKN', 'İl', 'Borç', 'Alacak', 'Bakiye', 'Durum'],
                array_map(fn($r) => [$r['title'], $r['vkn_tckn'], $r['city'], num($r['borc']), num($r['alacak']), num(abs($r['bakiye'])), $r['bakiye'] > 0 ? 'Alacaklıyız' : ($r['bakiye'] < 0 ? 'Borçluyuz' : '-')], $rows));
        }
        view('reports/balances', ['title' => 'Cari Bakiye Raporu', 'rows' => $rows, 'f' => $filter]);
    }

    /** Gelir - gider / kârlılık özeti */
    public function income(): void
    {
        $cid = Auth::requireCompany();
        $year = $this->year();
        $inv = DB::all(
            "SELECT SUBSTR(issue_date, 6, 2) AS m, direction, SUM(line_ext_total) AS total FROM invoices
             WHERE company_id = ? AND status = 'ONAYLI' AND issue_date BETWEEN ? AND ? GROUP BY SUBSTR(issue_date, 6, 2), direction",
            [$cid, "$year-01-01", "$year-12-31"]
        );
        $tx = DB::all(
            "SELECT SUBSTR(date, 6, 2) AS m, type, SUM(amount) AS total FROM transactions
             WHERE company_id = ? AND type IN ('gelir','gider') AND date BETWEEN ? AND ? GROUP BY SUBSTR(date, 6, 2), type",
            [$cid, "$year-01-01", "$year-12-31"]
        );
        $cats = DB::all(
            "SELECT COALESCE(category, 'Diğer') AS category, SUM(amount) AS total FROM transactions
             WHERE company_id = ? AND type = 'gider' AND date BETWEEN ? AND ? GROUP BY COALESCE(category, 'Diğer') ORDER BY total DESC",
            [$cid, "$year-01-01", "$year-12-31"]
        );
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[sprintf('%02d', $m)] = ['name' => self::MONTHS[$m - 1], 'satis' => 0, 'alis' => 0, 'gelir' => 0, 'gider' => 0];
        }
        foreach ($inv as $r) {
            $months[$r['m']][$r['direction']] = (float)$r['total'];
        }
        foreach ($tx as $r) {
            $months[$r['m']][$r['type']] = (float)$r['total'];
        }
        foreach ($months as &$mo) {
            $mo['net'] = r2($mo['satis'] + $mo['gelir'] - $mo['alis'] - $mo['gider']);
        }
        unset($mo);
        view('reports/income', ['title' => "Gelir - Gider Raporu $year", 'year' => $year, 'months' => $months, 'cats' => $cats]);
    }

    /** Ürün ve müşteri bazlı satış analizi */
    public function sales(): void
    {
        $cid = Auth::requireCompany();
        [$from, $to] = $this->range();
        $byProduct = DB::all(
            "SELECT l.name, l.unit_code, SUM(CASE WHEN i.invoice_type='IADE' THEN -l.quantity ELSE l.quantity END) AS qty,
                    SUM(CASE WHEN i.invoice_type='IADE' THEN -l.line_total ELSE l.line_total END) AS total, COUNT(DISTINCT i.id) AS invoices
             FROM invoice_lines l JOIN invoices i ON i.id = l.invoice_id
             WHERE i.company_id = ? AND i.direction = 'satis' AND i.status = 'ONAYLI' AND i.issue_date BETWEEN ? AND ?
             GROUP BY l.name, l.unit_code ORDER BY total DESC",
            [$cid, $from, $to]
        );
        $byCustomer = DB::all(
            "SELECT c.id, c.title, COUNT(i.id) AS invoices, SUM(i.line_ext_total) AS total
             FROM invoices i JOIN contacts c ON c.id = i.contact_id
             WHERE i.company_id = ? AND i.direction = 'satis' AND i.status = 'ONAYLI' AND i.issue_date BETWEEN ? AND ?
             GROUP BY c.id, c.title ORDER BY total DESC LIMIT 15",
            [$cid, $from, $to]
        );
        if (input('export') === 'csv') {
            csv_download('urun-satis-raporu.csv', ['Ürün/Hizmet', 'Miktar', 'Birim', 'Fatura Sayısı', 'Tutar (KDV hariç)'],
                array_map(fn($r) => [$r['name'], num($r['qty'], 4), unit_label($r['unit_code']), $r['invoices'], num($r['total'])], $byProduct));
        }
        view('reports/sales', ['title' => 'Satış Analizi', 'from' => $from, 'to' => $to, 'byProduct' => $byProduct, 'byCustomer' => $byCustomer]);
    }

    /** Stok durum ve değer raporu */
    public function stock(): void
    {
        $cid = Auth::requireCompany();
        $rows = DB::all('SELECT * FROM products WHERE company_id = ? AND track_stock = 1 ORDER BY name', [$cid]);
        if (input('export') === 'csv') {
            csv_download('stok-raporu.csv', ['Kod', 'Ürün', 'Stok', 'Birim', 'Alış Fiyatı', 'Stok Değeri', 'Kritik Seviye'],
                array_map(fn($r) => [$r['code'], $r['name'], num($r['stock_qty'], 4), unit_label($r['unit_code']), num($r['purchase_price']), num((float)$r['stock_qty'] * (float)$r['purchase_price']), num($r['critical_qty'], 4)], $rows));
        }
        view('reports/stock', ['title' => 'Stok Raporu', 'rows' => $rows]);
    }
}
