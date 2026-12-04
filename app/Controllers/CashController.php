<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\Codes;
use App\Services\Ledger;
use App\Services\Validator;

final class CashController
{
    public function index(): void
    {
        $cid = Auth::requireCompany();
        $accounts = Ledger::accountBalances($cid);
        $where = 't.company_id = ?';
        $params = [$cid];
        if ($acc = input_int('account_id')) {
            $where .= ' AND t.account_id = ?';
            $params[] = $acc;
        }
        $type = (string)input('type', '');
        if (isset(Ledger::TX_LABELS[$type])) {
            $where .= ' AND t.type = ?';
            $params[] = $type;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('from', ''))) {
            $where .= ' AND t.date >= ?';
            $params[] = input('from');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('to', ''))) {
            $where .= ' AND t.date <= ?';
            $params[] = input('to');
        }
        $total = (int)DB::val("SELECT COUNT(*) FROM transactions t WHERE $where", $params);
        $pg = paginate($total, 30);
        $sql = "SELECT t.*, a.name AS account, c.title AS contact, i.number AS invoice_no
                FROM transactions t JOIN accounts a ON a.id = t.account_id
                LEFT JOIN contacts c ON c.id = t.contact_id LEFT JOIN invoices i ON i.id = t.invoice_id
                WHERE $where ORDER BY t.date DESC, t.id DESC";
        if (input('export') === 'csv') {
            csv_download('kasa-banka-hareketleri.csv', ['Tarih', 'Hesap', 'İşlem', 'Kategori', 'Cari', 'Fatura', 'Açıklama', 'Giriş', 'Çıkış'],
                array_map(fn($r) => [dt($r['date']), $r['account'], Ledger::TX_LABELS[$r['type']] ?? $r['type'], $r['category'], $r['contact'], $r['invoice_no'], $r['description'],
                    in_array($r['type'], Ledger::TX_IN, true) ? num($r['amount']) : '', in_array($r['type'], Ledger::TX_OUT, true) ? num($r['amount']) : ''],
                DB::all($sql, $params)));
        }
        $rows = DB::all("$sql LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
        view('cash/index', ['title' => 'Kasa & Banka', 'accounts' => $accounts, 'rows' => $rows, 'pg' => $pg]);
    }

    public function account(): void
    {
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $a = $id ? (DB::one('SELECT * FROM accounts WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404)) : ['type' => 'banka', 'currency' => 'TRY', 'is_active' => 1, 'opening_balance' => 0];
        view('cash/account', ['title' => $id ? 'Hesap Düzenle' : 'Yeni Kasa / Banka Hesabı', 'a' => $a]);
    }

    public function accountSave(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $data = [
            'type'            => input('type') === 'kasa' ? 'kasa' : 'banka',
            'name'            => mb_substr((string)input('name'), 0, 150),
            'bank_name'       => mb_substr((string)input('bank_name'), 0, 150) ?: null,
            'iban'            => strtoupper(str_replace(' ', '', (string)input('iban'))) ?: null,
            'currency'        => isset(Codes::CURRENCIES[input('currency')]) ? input('currency') : 'TRY',
            'opening_balance' => parse_num(input('opening_balance')),
            'is_active'       => input('is_active') ? 1 : 0,
        ];
        if ($data['name'] === '' || !Validator::iban($data['iban'])) {
            set_old($_POST);
            flash('danger', $data['name'] === '' ? 'Hesap adı zorunludur.' : 'IBAN geçersiz.');
            redirect('cash/account', $id ? ['id' => $id] : []);
        }
        if ($id) {
            DB::one('SELECT id FROM accounts WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
            DB::update('accounts', $data, 'id = ? AND company_id = ?', [$id, $cid]);
        } else {
            $data['company_id'] = $cid;
            $data['created_at'] = now();
            DB::insert('accounts', $data);
        }
        activity('Kasa/banka hesabı kaydedildi', $data['name']);
        flash('success', 'Hesap kaydedildi.');
        redirect('cash');
    }

    /** Tahsilat / ödeme / gelir / gider formu */
    public function txForm(): void
    {
        $cid = Auth::requireCompany();
        $type = (string)input('type', 'tahsilat');
        if (!in_array($type, ['tahsilat', 'odeme', 'gelir', 'gider'], true)) {
            $type = 'tahsilat';
        }
        $accounts = DB::all('SELECT id, name, type FROM accounts WHERE company_id = ? AND is_active = 1 ORDER BY type DESC, name', [$cid]);
        $contacts = DB::all('SELECT id, title FROM contacts WHERE company_id = ? ORDER BY title', [$cid]);
        $balances = Ledger::contactBalances($cid);
        view('cash/tx', [
            'title' => Ledger::TX_LABELS[$type] . ' Ekle', 'type' => $type, 'accounts' => $accounts, 'contacts' => $contacts, 'balances' => $balances,
            'contact_id' => input_int('contact_id'), 'invoice_id' => input_int('invoice_id'), 'amount' => (string)input('amount', ''),
        ]);
    }

    public function txSave(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $type = (string)input('type');
        if (!in_array($type, ['tahsilat', 'odeme', 'gelir', 'gider'], true)) {
            abort(400);
        }
        $accountId = input_int('account_id');
        $contactId = input_int('contact_id') ?: null;
        $invoiceId = input_int('invoice_id') ?: null;
        $amount = r2(parse_num(input('amount')));
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('date')) ? input('date') : today();
        $errors = [];
        if (!DB::val('SELECT 1 FROM accounts WHERE id = ? AND company_id = ?', [$accountId, $cid])) {
            $errors[] = 'Geçerli bir kasa/banka hesabı seçin.';
        }
        if ($amount <= 0) {
            $errors[] = 'Tutar sıfırdan büyük olmalıdır.';
        }
        if (in_array($type, ['tahsilat', 'odeme'], true)) {
            if (!$contactId || !DB::val('SELECT 1 FROM contacts WHERE id = ? AND company_id = ?', [$contactId, $cid])) {
                $errors[] = 'Tahsilat/ödeme için cari seçmelisiniz.';
            }
        } else {
            $contactId = null;
        }
        if ($invoiceId && !DB::val('SELECT 1 FROM invoices WHERE id = ? AND company_id = ? AND contact_id = ?', [$invoiceId, $cid, $contactId])) {
            $invoiceId = null;
        }
        if ($errors) {
            set_old($_POST);
            flash('danger', implode('<br>', array_map('e', $errors)), true);
            redirect('cash/tx', ['type' => $type, 'contact_id' => $contactId, 'invoice_id' => $invoiceId]);
        }
        DB::insert('transactions', [
            'company_id' => $cid, 'account_id' => $accountId, 'contact_id' => $contactId, 'invoice_id' => $invoiceId, 'type' => $type,
            'category' => in_array($type, ['gelir', 'gider'], true) ? mb_substr((string)input('category'), 0, 100) : null,
            'date' => $date, 'amount' => $amount, 'description' => mb_substr((string)input('description'), 0, 500) ?: null,
            'created_by' => Auth::id(), 'created_at' => now(),
        ]);
        activity(Ledger::TX_LABELS[$type] . ' kaydedildi', money($amount));
        flash('success', Ledger::TX_LABELS[$type] . ' kaydedildi: ' . money($amount));
        if ($invoiceId) {
            redirect('invoices/show', ['id' => $invoiceId]);
        }
        if ($contactId && input('return') === 'contact') {
            redirect('contacts/show', ['id' => $contactId]);
        }
        redirect('cash');
    }

    public function txDelete(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        $t = DB::one('SELECT * FROM transactions WHERE id = ? AND company_id = ?', [$id, $cid]) ?? abort(404);
        if ($t['transfer_group']) {
            DB::exec('DELETE FROM transactions WHERE transfer_group = ? AND company_id = ?', [$t['transfer_group'], $cid]);
        } else {
            DB::exec('DELETE FROM transactions WHERE id = ? AND company_id = ?', [$id, $cid]);
        }
        activity('Kasa/banka hareketi silindi', money($t['amount']) . ' ' . $t['type']);
        flash('success', 'Hareket silindi.');
        back('cash');
    }

    /** Hesaplar arası virman */
    public function transfer(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $from = input_int('from_account');
        $to = input_int('to_account');
        $amount = r2(parse_num(input('amount')));
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('date')) ? input('date') : today();
        $valid = $from !== $to && $amount > 0
            && DB::val('SELECT 1 FROM accounts WHERE id = ? AND company_id = ?', [$from, $cid])
            && DB::val('SELECT 1 FROM accounts WHERE id = ? AND company_id = ?', [$to, $cid]);
        if (!$valid) {
            flash('danger', 'Virman için farklı iki hesap ve geçerli tutar seçin.');
            redirect('cash');
        }
        $group = uuid_v4();
        $desc = mb_substr((string)input('description'), 0, 500) ?: 'Hesaplar arası virman';
        DB::tx(function () use ($cid, $from, $to, $amount, $date, $group, $desc) {
            foreach ([[$from, 'virman_cikis'], [$to, 'virman_giris']] as [$acc, $type]) {
                DB::insert('transactions', [
                    'company_id' => $cid, 'account_id' => $acc, 'type' => $type, 'date' => $date, 'amount' => $amount,
                    'description' => $desc, 'transfer_group' => $group, 'created_by' => Auth::id(), 'created_at' => now(),
                ]);
            }
        });
        activity('Virman yapıldı', money($amount));
        flash('success', 'Virman kaydedildi: ' . money($amount));
        redirect('cash');
    }
}
