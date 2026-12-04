<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\BulkInvoiceImporter;
use App\Services\Codes;
use App\Services\EBelge\EBelgeService;
use App\Services\InvoiceService;
use RuntimeException;

final class InvoiceController
{
    private function dir(): string
    {
        return input('dir') === 'alis' ? 'alis' : 'satis';
    }

    public function index(): void
    {
        $cid = Auth::requireCompany();
        $dir = $this->dir();
        $where = 'i.company_id = ? AND i.direction = ?';
        $params = [$cid, $dir];
        if ($q = (string)input('q', '')) {
            $where .= ' AND (i.number LIKE ? OR c.title LIKE ? OR c.vkn_tckn LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $status = (string)input('status', '');
        if (in_array($status, ['TASLAK', 'ONAYLI', 'IPTAL'], true)) {
            $where .= ' AND i.status = ?';
            $params[] = $status;
        }
        $doc = (string)input('doc_type', '');
        if (in_array($doc, ['EFATURA', 'EARSIV', 'KAGIT'], true)) {
            $where .= ' AND i.doc_type = ?';
            $params[] = $doc;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('from', ''))) {
            $where .= ' AND i.issue_date >= ?';
            $params[] = input('from');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('to', ''))) {
            $where .= ' AND i.issue_date <= ?';
            $params[] = input('to');
        }
        $base = "FROM invoices i JOIN contacts c ON c.id = i.contact_id WHERE $where";
        $sum = DB::one("SELECT COUNT(*) AS cnt, COALESCE(SUM(CASE WHEN i.status='ONAYLI' THEN i.line_ext_total END),0) AS net,
                        COALESCE(SUM(CASE WHEN i.status='ONAYLI' THEN i.vat_total END),0) AS vat,
                        COALESCE(SUM(CASE WHEN i.status='ONAYLI' THEN i.payable_total END),0) AS total $base", $params);
        $pg = paginate((int)$sum['cnt'], 25);
        $rows = DB::all("SELECT i.*, c.title AS contact, c.vkn_tckn $base ORDER BY i.issue_date DESC, i.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

        if (input('export') === 'csv') {
            $all = DB::all("SELECT i.*, c.title AS contact, c.vkn_tckn $base ORDER BY i.issue_date, i.id", $params);
            csv_download(($dir === 'satis' ? 'satis' : 'alis') . '-faturalari.csv',
                ['Tarih', 'Fatura No', 'Cari', 'VKN/TCKN', 'Tür', 'Tip', 'Matrah', 'KDV', 'Tevkifat', 'Ödenecek', 'Durum', 'e-Belge Durumu', 'ETTN'],
                array_map(fn($r) => [dt($r['issue_date']), $r['number'], $r['contact'], $r['vkn_tckn'], doc_type_label($r['doc_type']),
                    Codes::INVOICE_TYPES[$r['invoice_type']] ?? $r['invoice_type'], num($r['line_ext_total']), num($r['vat_total']),
                    num($r['withholding_total']), num($r['payable_total']), $r['status'], $r['ebelge_status'], $r['uuid']], $all));
        }
        view('invoices/index', [
            'title' => $dir === 'satis' ? 'Satış Faturaları' : 'Alış Faturaları',
            'dir' => $dir, 'rows' => $rows, 'pg' => $pg, 'sum' => $sum,
        ]);
    }

    public function form(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $company = Auth::company();
        if ($id) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
            if (!InvoiceService::isEditable($inv)) {
                flash('warning', 'Bu fatura düzenlenemez.');
                redirect('invoices/show', ['id' => $id]);
            }
            $lines = InvoiceService::lines($id);
            $dir = $inv['direction'];
        } else {
            $dir = $this->dir();
            $inv = [
                'direction' => $dir, 'contact_id' => input_int('contact_id') ?: null, 'issue_date' => today(), 'issue_time' => date('H:i'),
                'due_date' => date('Y-m-d', strtotime('+30 days')), 'doc_type' => $dir === 'alis' ? 'EFATURA' : ((int)$company['is_efatura_user'] ? 'EARSIV' : 'KAGIT'),
                'profile' => 'TEMELFATURA', 'invoice_type' => 'SATIS', 'currency' => 'TRY', 'notes' => '', 'number' => '',
                'withholding_code' => '', 'exemption_code' => '',
            ];
            $lines = [];
        }
        $types = $dir === 'satis' ? "('musteri','her_ikisi')" : "('tedarikci','her_ikisi')";
        $contacts = DB::all("SELECT id, title, vkn_tckn, is_efatura_user, efatura_alias, type FROM contacts WHERE company_id = ? ORDER BY CASE WHEN type IN $types THEN 0 ELSE 1 END, title", [$cid]);
        $products = DB::all('SELECT id, code, name, unit_code, vat_rate, sale_price, purchase_price, stock_qty, track_stock FROM products WHERE company_id = ? AND is_active = 1 ORDER BY name', [$cid]);

        view('invoices/form', [
            'title' => ($id ? 'Fatura Düzenle' : 'Yeni ' . ($dir === 'satis' ? 'Satış' : 'Alış') . ' Faturası'),
            'inv' => $inv, 'lines' => $lines, 'dir' => $dir, 'contacts' => $contacts, 'products' => $products, 'company' => $company,
        ]);
    }

    public function save(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id') ?: null;
        $rawLines = $_POST['lines'] ?? [];
        $lines = [];
        if (is_array($rawLines)) {
            foreach ($rawLines as $l) {
                if (!is_array($l)) {
                    continue;
                }
                $lines[] = [
                    'product_id'    => (int)($l['product_id'] ?? 0) ?: null,
                    'name'          => trim((string)($l['name'] ?? '')),
                    'quantity'      => parse_num($l['quantity'] ?? 0),
                    'unit_code'     => (string)($l['unit_code'] ?? 'C62'),
                    'unit_price'    => max(0, parse_num($l['unit_price'] ?? 0)),
                    'discount_rate' => parse_num($l['discount_rate'] ?? 0),
                    'vat_rate'      => in_array((int)($l['vat_rate'] ?? 20), Codes::VAT_RATES, true) ? (int)$l['vat_rate'] : 20,
                ];
            }
        }
        $header = [
            'contact_id' => input_int('contact_id'), 'direction' => $this->dir(), 'doc_type' => input('doc_type'), 'profile' => input('profile'),
            'invoice_type' => input('invoice_type'), 'issue_date' => input('issue_date'), 'issue_time' => input('issue_time'),
            'due_date' => input('due_date'), 'currency' => input('currency'), 'notes' => input('notes'), 'number' => input('number'),
            'withholding_code' => input('withholding_code'), 'exemption_code' => input('exemption_code'),
        ];
        try {
            $newId = InvoiceService::save($cid, $header, $lines, $id, Auth::id());
        } catch (RuntimeException $e) {
            set_old($_POST);
            flash('danger', $e->getMessage());
            $id ? redirect('invoices/edit', ['id' => $id]) : redirect('invoices/create', ['dir' => $this->dir()]);
        }
        activity($id ? 'Fatura güncellendi' : 'Fatura oluşturuldu', '#' . $newId);
        $action = (string)input('action', 'save');
        if ($this->dir() === 'satis' && in_array($action, ['approve', 'send'], true)) {
            try {
                $no = InvoiceService::approve($cid, $newId);
                flash('success', "Fatura onaylandı. Fatura No: $no");
                if ($action === 'send') {
                    $r = EBelgeService::send($cid, $newId);
                    flash($r['ok'] ? 'success' : 'danger', nl2br(e($r['message'])), true);
                }
            } catch (RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
        } else {
            flash('success', 'Fatura kaydedildi.');
        }
        redirect('invoices/show', ['id' => $newId]);
    }

    public function show(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        $contact = DB::one('SELECT * FROM contacts WHERE id = ?', [$inv['contact_id']]);
        $lines = InvoiceService::lines($id);
        $payments = DB::all('SELECT t.*, a.name AS account FROM transactions t JOIN accounts a ON a.id = t.account_id WHERE t.invoice_id = ? AND t.company_id = ? ORDER BY t.date', [$id, $cid]);
        $logs = DB::all('SELECT * FROM ebelge_logs WHERE invoice_id = ? AND company_id = ? ORDER BY id DESC', [$id, $cid]);
        $accounts = DB::all('SELECT id, name, type FROM accounts WHERE company_id = ? AND is_active = 1 ORDER BY type DESC, name', [$cid]);
        $paid = array_sum(array_map(fn($p) => (float)$p['amount'], $payments));
        view('invoices/show', [
            'title' => ($inv['number'] ?: 'Taslak Fatura'), 'inv' => $inv, 'contact' => $contact, 'lines' => $lines,
            'payments' => $payments, 'logs' => $logs, 'accounts' => $accounts, 'paid' => $paid, 'company' => Auth::company(),
        ]);
    }

    public function approve(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        try {
            $no = InvoiceService::approve($cid, $id);
            activity('Fatura onaylandı', $no);
            flash('success', "Fatura onaylandı. Fatura No: $no");
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('invoices/show', ['id' => $id]);
    }

    public function cancel(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        try {
            InvoiceService::cancel($cid, $id);
            activity('Fatura iptal edildi', '#' . $id);
            flash('success', 'Fatura iptal edildi.');
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('invoices/show', ['id' => $id]);
    }

    public function delete(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        if ($inv['status'] !== 'TASLAK') {
            flash('danger', 'Yalnızca taslak faturalar silinebilir. Onaylı faturalar iptal edilmelidir.');
            redirect('invoices/show', ['id' => $id]);
        }
        DB::exec('DELETE FROM invoices WHERE id = ?', [$id]);
        activity('Taslak fatura silindi', '#' . $id);
        flash('success', 'Taslak fatura silindi.');
        redirect('invoices', ['dir' => $inv['direction']]);
    }

    public function copy(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        $lines = InvoiceService::lines($id);
        $inv['issue_date'] = today();
        $inv['issue_time'] = date('H:i:s');
        $inv['due_date'] = date('Y-m-d', strtotime('+30 days'));
        $inv['number'] = $inv['direction'] === 'alis' ? '' : null;
        $inv['source'] = 'MANUEL';
        $inv['ebelge_status'] = null;
        unset($inv['uuid']);
        $newId = InvoiceService::save($cid, $inv, $lines, null, Auth::id());
        flash('success', 'Fatura kopyalandı. Yeni kayıt taslak olarak oluşturuldu.');
        redirect('invoices/edit', ['id' => $newId]);
    }

    public function print(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        $company = Auth::company();
        $contact = DB::one('SELECT * FROM contacts WHERE id = ?', [$inv['contact_id']]);
        $lines = InvoiceService::lines($id);
        // Satış: biz satıcıyız, alış: cari satıcı
        [$seller, $buyer] = $inv['direction'] === 'satis'
            ? [['title' => $company['title'], 'vkn' => $company['vkn'], 'tax_office' => $company['tax_office'], 'address' => $company['address'], 'district' => $company['district'], 'city' => $company['city'], 'phone' => $company['phone'], 'email' => $company['email'], 'website' => $company['website'], 'mersis' => $company['mersis_no'], 'iban' => $company['iban']],
               ['title' => $contact['title'], 'vkn' => $contact['vkn_tckn'], 'tax_office' => $contact['tax_office'], 'address' => $contact['address'], 'district' => $contact['district'], 'city' => $contact['city'], 'phone' => $contact['phone'], 'email' => $contact['email']]]
            : [['title' => $contact['title'], 'vkn' => $contact['vkn_tckn'], 'tax_office' => $contact['tax_office'], 'address' => $contact['address'], 'district' => $contact['district'], 'city' => $contact['city'], 'phone' => $contact['phone'], 'email' => $contact['email'], 'website' => '', 'mersis' => '', 'iban' => $contact['iban']],
               ['title' => $company['title'], 'vkn' => $company['vkn'], 'tax_office' => $company['tax_office'], 'address' => $company['address'], 'district' => $company['district'], 'city' => $company['city'], 'phone' => $company['phone'], 'email' => $company['email']]];
        view('invoices/print', ['title' => 'Fatura ' . ($inv['number'] ?? ''), 'inv' => $inv, 'seller' => $seller, 'buyer' => $buyer, 'lines' => $lines], null);
    }

    public function xml(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $inv = DB::one('SELECT number, uuid FROM invoices WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        $xml = EBelgeService::xml($cid, $id);
        header('Content-Type: application/xml; charset=utf-8');
        $disp = input('view') === '1' ? 'inline' : 'attachment';
        header('Content-Disposition: ' . $disp . '; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '', ($inv['number'] ?: $inv['uuid'])) . '.xml"');
        echo $xml;
        exit;
    }

    // -----------------------------------------------------------------
    // Excel / CSV ile TOPLU fatura içe aktarma
    // -----------------------------------------------------------------

    public function importForm(): void
    {
        Auth::requireCompany();
        view('invoices/import', [
            'title'    => 'Excel / CSV ile Toplu Fatura',
            'headers'  => BulkInvoiceImporter::TEMPLATE_HEADERS,
            'company'  => Auth::company(),
        ]);
    }

    public function import(): void
    {
        require_post();
        $cid = Auth::requireCompany();

        $file = $_FILES['file'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || !is_uploaded_file($file['tmp_name'] ?? '')) {
            flash('danger', 'Lütfen bir .xlsx veya .csv dosyası seçin.');
            redirect('invoices/import');
        }
        if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) {
            flash('danger', 'Dosya yüklenemedi (hata kodu ' . (int)$file['error'] . ').');
            redirect('invoices/import');
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            flash('danger', 'Dosya çok büyük (en fazla 5 MB).');
            redirect('invoices/import');
        }

        $autoCreate = (string)input('auto_create', '1') === '1';
        $approve    = (string)input('approve', '') === '1';

        try {
            $rows = BulkInvoiceImporter::readFile($file['tmp_name'], (string)$file['name']);
            $res  = BulkInvoiceImporter::import($cid, Auth::id(), Auth::company() ?? [], $rows, $autoCreate, $approve);
        } catch (RuntimeException $e) {
            flash('danger', e($e->getMessage()));
            redirect('invoices/import');
        }

        $parts = [];
        if ($res['invoices'] > 0) {
            $parts[] = '<b>' . $res['invoices'] . '</b> fatura (' . $res['lines'] . ' kalem) oluşturuldu' . ($approve ? ' ve onaylandı' : ' (taslak)') . '.';
        }
        if ($res['contacts_created'] > 0) {
            $parts[] = '<b>' . $res['contacts_created'] . '</b> yeni cari eklendi.';
        }
        $msg = $parts ? implode(' ', $parts) : 'Hiç fatura oluşturulamadı.';

        foreach (array_slice($res['warnings'], 0, 10) as $w) {
            $msg .= '<br><span class="text-warning-emphasis">⚠ ' . e($w) . '</span>';
        }
        if ($res['errors']) {
            $msg .= '<br><b>' . count($res['errors']) . ' hata:</b>';
            foreach (array_slice($res['errors'], 0, 15) as $er) {
                $msg .= '<br><span class="text-danger">• ' . e($er) . '</span>';
            }
            if (count($res['errors']) > 15) {
                $msg .= '<br><span class="text-danger">… ve ' . (count($res['errors']) - 15) . ' hata daha.</span>';
            }
        }

        flash($res['invoices'] > 0 ? 'success' : 'danger', $msg, true);
        if ($res['invoices'] > 0) {
            redirect('invoices', ['dir' => 'satis', 'status' => $approve ? 'ONAYLI' : 'TASLAK']);
        }
        redirect('invoices/import');
    }

    public function importTemplate(): void
    {
        Auth::requireCompany();
        $delim = ';';
        $out = "\xEF\xBB\xBF"; // Excel'in UTF-8 tanıması için BOM
        $out .= implode($delim, BulkInvoiceImporter::TEMPLATE_HEADERS) . "\r\n";
        foreach (BulkInvoiceImporter::TEMPLATE_SAMPLES as $row) {
            $out .= implode($delim, array_map(fn($c) => str_contains((string)$c, $delim) ? '"' . str_replace('"', '""', (string)$c) . '"' : (string)$c, $row)) . "\r\n";
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="deftera-toplu-fatura-sablonu.csv"');
        echo $out;
        exit;
    }
}
