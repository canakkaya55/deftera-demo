<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\EBelge\EBelgeService;
use App\Services\Ledger;
use App\Services\Validator;

final class ContactController
{
    public function index(): void
    {
        $cid = Auth::requireCompany();
        [$where, $params] = $this->filters($cid);
        $total = (int)DB::val("SELECT COUNT(*) FROM contacts WHERE $where", $params);
        $pg = paginate($total, 25);
        $rows = DB::all("SELECT * FROM contacts WHERE $where ORDER BY title LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
        $balances = Ledger::contactBalances($cid);
        view('contacts/index', ['title' => 'Cari Hesaplar', 'rows' => $rows, 'balances' => $balances, 'pg' => $pg]);
    }

    private function filters(int $cid): array
    {
        $where = 'company_id = ?';
        $params = [$cid];
        if ($q = (string)input('q', '')) {
            $where .= ' AND (title LIKE ? OR vkn_tckn LIKE ? OR email LIKE ? OR phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $type = (string)input('type', '');
        if (in_array($type, ['musteri', 'tedarikci'], true)) {
            $where .= " AND (type = ? OR type = 'her_ikisi')";
            $params[] = $type;
        }
        if (input('efatura') === '1') {
            $where .= ' AND is_efatura_user = 1';
        }
        return [$where, $params];
    }

    public function form(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $c = $id ? (DB::one('SELECT * FROM contacts WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404)) : ['type' => 'musteri', 'country' => 'Türkiye', 'is_person' => 0];
        view('contacts/form', ['title' => $id ? 'Cari Düzenle' : 'Yeni Cari', 'c' => $c]);
    }

    public function save(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $isPerson = input('is_person') ? 1 : 0;
        $first = mb_substr((string)input('first_name'), 0, 100);
        $last = mb_substr((string)input('last_name'), 0, 100);
        $data = [
            'type'       => in_array(input('type'), ['musteri', 'tedarikci', 'her_ikisi'], true) ? input('type') : 'musteri',
            'is_person'  => $isPerson,
            'first_name' => $isPerson ? $first : null,
            'last_name'  => $isPerson ? $last : null,
            'title'      => mb_substr($isPerson && (string)input('title') === '' ? trim("$first $last") : (string)input('title'), 0, 250),
            'vkn_tckn'   => preg_replace('/\D/', '', (string)input('vkn_tckn')) ?: null,
            'tax_office' => mb_substr((string)input('tax_office'), 0, 120) ?: null,
            'address'    => mb_substr((string)input('address'), 0, 500) ?: null,
            'district'   => mb_substr((string)input('district'), 0, 100) ?: null,
            'city'       => mb_substr((string)input('city'), 0, 100) ?: null,
            'country'    => mb_substr((string)input('country', 'Türkiye'), 0, 100) ?: 'Türkiye',
            'phone'      => mb_substr((string)input('phone'), 0, 50) ?: null,
            'email'      => mb_substr((string)input('email'), 0, 190) ?: null,
            'iban'       => strtoupper(str_replace(' ', '', (string)input('iban'))) ?: null,
            'notes'      => mb_substr((string)input('notes'), 0, 1000) ?: null,
        ];
        $errors = [];
        if ($data['title'] === '') {
            $errors[] = 'Ünvan / Ad Soyad zorunludur.';
        }
        if ($data['vkn_tckn'] && !Validator::vknOrTckn($data['vkn_tckn'])) {
            $errors[] = 'VKN/TCKN geçersiz (algoritma kontrolü başarısız).';
        }
        if ($isPerson && $data['vkn_tckn'] && strlen($data['vkn_tckn']) !== 11) {
            $errors[] = 'Şahıs carilerde 11 haneli TCKN girilmelidir.';
        }
        if (!Validator::email($data['email'])) {
            $errors[] = 'E-posta adresi geçersiz.';
        }
        if (!Validator::iban($data['iban'])) {
            $errors[] = 'IBAN geçersiz.';
        }
        if ($data['vkn_tckn']) {
            $dup = DB::val('SELECT id FROM contacts WHERE company_id = ? AND vkn_tckn = ? AND id <> ?', [$cid, $data['vkn_tckn'], $id]);
            if ($dup) {
                $errors[] = 'Bu VKN/TCKN ile kayıtlı başka bir cari var.';
            }
        }
        if ($errors) {
            set_old($_POST);
            flash('danger', implode('<br>', array_map('e', $errors)), true);
            $id ? redirect('contacts/edit', ['id' => $id]) : redirect('contacts/create');
        }

        if ($id) {
            DB::one('SELECT id FROM contacts WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
            $old = DB::one('SELECT vkn_tckn FROM contacts WHERE id = ?', [$id]);
            if ($old['vkn_tckn'] !== $data['vkn_tckn']) {
                $data['is_efatura_user'] = 0;
                $data['efatura_alias'] = null;
            }
            DB::update('contacts', $data, 'id = ? AND company_id = ?', [$id, $cid]);
            activity('Cari güncellendi', $data['title']);
        } else {
            $data['company_id'] = $cid;
            $data['created_at'] = now();
            $id = DB::insert('contacts', $data);
            activity('Cari oluşturuldu', $data['title']);
        }

        // VKN/TCKN girildiyse otomatik mükellef sorgusu
        if ($data['vkn_tckn'] && Validator::vknOrTckn($data['vkn_tckn'])) {
            try {
                $r = EBelgeService::checkContact($cid, $id);
                flash('info', 'GİB mükellef sorgusu: ' . $r['message']);
            } catch (\Throwable) {
                // sorgu başarısızsa kaydı etkilemez
            }
        }
        flash('success', 'Cari kaydedildi.');
        if (input('return') === 'invoice') {
            redirect('invoices/create', ['dir' => 'satis', 'contact_id' => $id]);
        }
        redirect('contacts/show', ['id' => $id]);
    }

    public function show(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $c = DB::one('SELECT * FROM contacts WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        $from = (string)input('from', '');
        $to = (string)input('to', '');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : null;
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : null;
        $statement = Ledger::statement($cid, $id, $from, $to);
        $balance = Ledger::contactBalance($cid, $id);
        $accounts = DB::all('SELECT id, name, type FROM accounts WHERE company_id = ? AND is_active = 1 ORDER BY type, name', [$cid]);
        if (input('export') === 'csv') {
            csv_download('cari-ekstre-' . $id . '.csv', ['Tarih', 'Açıklama', 'Borç', 'Alacak', 'Bakiye'], array_map(
                fn($r) => [dt($r['date']), $r['desc'], num($r['borc']), num($r['alacak']), num($r['bakiye'])],
                $statement['rows']
            ));
        }
        view('contacts/show', ['title' => $c['title'], 'c' => $c, 'st' => $statement, 'balance' => $balance, 'accounts' => $accounts, 'from' => $from, 'to' => $to]);
    }

    public function delete(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $c = DB::one('SELECT * FROM contacts WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        $used = (int)DB::val('SELECT COUNT(*) FROM invoices WHERE contact_id = ?', [$id]) + (int)DB::val('SELECT COUNT(*) FROM transactions WHERE contact_id = ?', [$id]);
        if ($used) {
            flash('danger', 'Hareket görmüş cari silinemez.');
            redirect('contacts/show', ['id' => $id]);
        }
        DB::exec('DELETE FROM contacts WHERE id = ? AND company_id = ?', [$id, $cid]);
        activity('Cari silindi', $c['title']);
        flash('success', 'Cari silindi.');
        redirect('contacts');
    }

    /** GİB e-Fatura mükellef sorgusu */
    public function check(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        try {
            $r = EBelgeService::checkContact($cid, $id);
            flash($r['registered'] ? 'success' : 'warning', $r['message'] . (!empty($r['data']['alias']) ? ' — Posta kutusu: ' . $r['data']['alias'] : ''));
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('contacts/show', ['id' => $id]);
    }

    public function export(): void
    {
        $cid = Auth::requireCompany();
        [$where, $params] = $this->filters($cid);
        $rows = DB::all("SELECT * FROM contacts WHERE $where ORDER BY title", $params);
        $bal = Ledger::contactBalances($cid);
        $types = ['musteri' => 'Müşteri', 'tedarikci' => 'Tedarikçi', 'her_ikisi' => 'Müşteri/Tedarikçi'];
        csv_download('cariler.csv', ['Ünvan', 'Tür', 'VKN/TCKN', 'Vergi Dairesi', 'İl', 'Telefon', 'E-posta', 'e-Fatura', 'Bakiye'], array_map(fn($r) => [
            $r['title'], $types[$r['type']] ?? $r['type'], $r['vkn_tckn'], $r['tax_office'], $r['city'], $r['phone'], $r['email'],
            $r['is_efatura_user'] ? 'Evet' : 'Hayır', num($bal[$r['id']]['bakiye'] ?? 0),
        ], $rows));
    }
}
