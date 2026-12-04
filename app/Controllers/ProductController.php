<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\Codes;

final class ProductController
{
    public function index(): void
    {
        $cid = Auth::requireCompany();
        $where = 'company_id = ?';
        $params = [$cid];
        if ($q = (string)input('q', '')) {
            $where .= ' AND (name LIKE ? OR code LIKE ?)';
            array_push($params, "%$q%", "%$q%");
        }
        if (input('low') === '1') {
            $where .= ' AND track_stock = 1 AND stock_qty <= critical_qty';
        }
        $total = (int)DB::val("SELECT COUNT(*) FROM products WHERE $where", $params);
        $pg = paginate($total, 25);
        $rows = DB::all("SELECT * FROM products WHERE $where ORDER BY is_active DESC, name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
        if (input('export') === 'csv') {
            $all = DB::all("SELECT * FROM products WHERE $where ORDER BY name", $params);
            csv_download('urunler.csv', ['Kod', 'Ad', 'Birim', 'KDV %', 'Satış Fiyatı', 'Alış Fiyatı', 'Stok'], array_map(fn($r) => [
                $r['code'], $r['name'], unit_label($r['unit_code']), num($r['vat_rate']), num($r['sale_price']), num($r['purchase_price']),
                $r['track_stock'] ? num($r['stock_qty'], 4) : '-',
            ], $all));
        }
        view('products/index', ['title' => 'Ürün & Hizmetler', 'rows' => $rows, 'pg' => $pg]);
    }

    public function form(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $p = $id ? (DB::one('SELECT * FROM products WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404))
            : ['unit_code' => 'C62', 'vat_rate' => 20, 'track_stock' => 1, 'is_active' => 1, 'stock_qty' => 0, 'critical_qty' => 0];
        $moves = $id ? DB::all(
            "SELECT i.id, i.number, i.issue_date, i.direction, i.invoice_type, l.quantity, l.unit_price, c.title AS contact
             FROM invoice_lines l JOIN invoices i ON i.id = l.invoice_id JOIN contacts c ON c.id = i.contact_id
             WHERE l.product_id = ? AND i.company_id = ? AND i.status = 'ONAYLI' ORDER BY i.issue_date DESC LIMIT 30",
            [$id, $cid]
        ) : [];
        view('products/form', ['title' => $id ? 'Ürün Düzenle' : 'Yeni Ürün / Hizmet', 'p' => $p, 'moves' => $moves]);
    }

    public function save(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $data = [
            'code'           => mb_substr((string)input('code'), 0, 50) ?: null,
            'name'           => mb_substr((string)input('name'), 0, 250),
            'unit_code'      => isset(Codes::UNITS[input('unit_code')]) ? input('unit_code') : 'C62',
            'vat_rate'       => in_array((int)input('vat_rate'), Codes::VAT_RATES, true) ? (int)input('vat_rate') : 20,
            'sale_price'     => max(0, parse_num(input('sale_price'))),
            'purchase_price' => max(0, parse_num(input('purchase_price'))),
            'track_stock'    => input('track_stock') ? 1 : 0,
            'critical_qty'   => max(0, parse_num(input('critical_qty'))),
            'is_active'      => input('is_active') ? 1 : 0,
        ];
        if ($data['name'] === '') {
            set_old($_POST);
            flash('danger', 'Ürün adı zorunludur.');
            $id ? redirect('products/edit', ['id' => $id]) : redirect('products/create');
        }
        if ($data['code'] && DB::val('SELECT id FROM products WHERE company_id = ? AND code = ? AND id <> ?', [$cid, $data['code'], $id])) {
            set_old($_POST);
            flash('danger', 'Bu stok kodu başka bir üründe kullanılıyor.');
            $id ? redirect('products/edit', ['id' => $id]) : redirect('products/create');
        }
        if ($id) {
            DB::one('SELECT id FROM products WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
            DB::update('products', $data, 'id = ? AND company_id = ?', [$id, $cid]);
        } else {
            $data['company_id'] = $cid;
            $data['stock_qty'] = $data['track_stock'] ? parse_num(input('stock_qty')) : 0; // açılış stoğu
            $data['created_at'] = now();
            $id = DB::insert('products', $data);
        }
        activity('Ürün kaydedildi', $data['name']);
        flash('success', 'Ürün / hizmet kaydedildi.');
        redirect('products');
    }

    public function delete(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $p = DB::one('SELECT * FROM products WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        if (DB::val('SELECT 1 FROM invoice_lines WHERE product_id = ? LIMIT 1', [$id])) {
            DB::update('products', ['is_active' => 0], 'id = ?', [$id]);
            flash('warning', 'Faturalarda kullanılan ürün silinemez; pasife alındı.');
        } else {
            DB::exec('DELETE FROM products WHERE id = ?', [$id]);
            flash('success', 'Ürün silindi.');
        }
        activity('Ürün silindi/pasif', $p['name']);
        redirect('products');
    }
}
