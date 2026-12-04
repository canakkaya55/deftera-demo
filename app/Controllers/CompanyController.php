<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\DB;
use App\Services\Ledger;
use App\Services\Validator;

/**
 * Mali müşavir modu: birden fazla mükellef firmanın yönetimi.
 */
final class CompanyController
{
    public function switch(): void
    {
        require_post();
        Auth::requireLogin();
        $id = input_int('company_id');
        if (Auth::setCompany($id)) {
            $c = Auth::company();
            flash('success', 'Aktif firma: ' . $c['title']);
            activity('Firma değiştirildi', $c['title']);
        } else {
            flash('danger', 'Bu firmaya erişim yetkiniz yok.');
        }
        redirect((string)input('return', 'dashboard') === 'companies' ? 'companies' : 'dashboard');
    }

    public function index(): void
    {
        Auth::requireLogin();
        $companies = Auth::companies();
        foreach ($companies as &$c) {
            $c = DB::one('SELECT * FROM companies WHERE id = ?', [$c['id']]);
            $c['sales_year'] = (float)DB::val("SELECT COALESCE(SUM(line_ext_total),0) FROM invoices WHERE company_id = ? AND direction='satis' AND status='ONAYLI' AND issue_date >= ?", [$c['id'], date('Y-01-01')]);
            $c['purchases_year'] = (float)DB::val("SELECT COALESCE(SUM(line_ext_total),0) FROM invoices WHERE company_id = ? AND direction='alis' AND status='ONAYLI' AND issue_date >= ?", [$c['id'], date('Y-01-01')]);
            $c['vat_month'] = (float)DB::val("SELECT COALESCE(SUM(CASE WHEN direction='satis' THEN vat_total - withholding_total ELSE -vat_total END),0) FROM invoices WHERE company_id = ? AND status='ONAYLI' AND issue_date >= ?", [$c['id'], date('Y-m-01')]);
            $c['pending_eb'] = (int)DB::val("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND direction='satis' AND status='ONAYLI' AND ebelge_status IN ('KUYRUKTA','HATA')", [$c['id']]);
            $c['cash'] = array_sum(array_column(Ledger::accountBalances((int)$c['id']), 'balance'));
            $c['contacts'] = (int)DB::val('SELECT COUNT(*) FROM contacts WHERE company_id = ?', [$c['id']]);
        }
        view('companies/index', ['title' => 'Firmalar (Mükellefler)', 'companies' => $companies]);
    }

    public function create(): void
    {
        Auth::requireAdmin();
        view('companies/form', ['title' => 'Yeni Firma', 'c' => []]);
    }

    public function edit(): void
    {
        Auth::requireAdmin();
        $c = DB::one('SELECT * FROM companies WHERE id = ?', [input_int('id')]) ?? abort(404);
        view('companies/form', ['title' => 'Firma Düzenle', 'c' => $c]);
    }

    public function save(): void
    {
        require_post();
        Auth::requireAdmin();
        $id = input_int('id');
        $data = self::collect();
        $errors = self::validate($data);
        if ($errors) {
            set_old($_POST);
            flash('danger', implode('<br>', array_map('e', $errors)), true);
            $id ? redirect('companies/edit', ['id' => $id]) : redirect('companies/create');
        }
        if ($id) {
            DB::update('companies', $data, 'id = ?', [$id]);
            activity('Firma güncellendi', $data['title']);
        } else {
            $data['created_at'] = now();
            $id = DB::insert('companies', $data);
            DB::insert('accounts', ['company_id' => $id, 'type' => 'kasa', 'name' => 'Merkez Kasa', 'currency' => 'TRY', 'opening_balance' => 0, 'is_active' => 1, 'created_at' => now()]);
            Auth::setCompany($id);
            activity('Firma oluşturuldu', $data['title']);
        }
        flash('success', 'Firma bilgileri kaydedildi.');
        redirect('companies');
    }

    public function delete(): void
    {
        require_post();
        Auth::requireAdmin();
        $id = input_int('id');
        $c = DB::one('SELECT * FROM companies WHERE id = ?', [$id]) ?? abort(404);
        if ((int)DB::val('SELECT COUNT(*) FROM invoices WHERE company_id = ?', [$id]) > 0) {
            flash('danger', 'Faturası bulunan firma silinemez. Yasal saklama süresi boyunca kayıtlar korunmalıdır.');
            redirect('companies');
        }
        DB::exec('DELETE FROM companies WHERE id = ?', [$id]);
        if (Auth::companyId() === $id) {
            unset($_SESSION['cid']);
        }
        activity('Firma silindi', $c['title']);
        flash('success', 'Firma silindi.');
        redirect('companies');
    }

    public static function collect(): array
    {
        return [
            'title'             => mb_substr((string)input('title'), 0, 250),
            'vkn'               => preg_replace('/\D/', '', (string)input('vkn')),
            'tax_office'        => mb_substr((string)input('tax_office'), 0, 120),
            'address'           => mb_substr((string)input('address'), 0, 500),
            'district'          => mb_substr((string)input('district'), 0, 100),
            'city'              => mb_substr((string)input('city'), 0, 100),
            'phone'             => mb_substr((string)input('phone'), 0, 50),
            'email'             => mb_substr((string)input('email'), 0, 190),
            'website'           => mb_substr((string)input('website'), 0, 190),
            'iban'              => strtoupper(str_replace(' ', '', (string)input('iban'))),
            'mersis_no'         => mb_substr((string)input('mersis_no'), 0, 30) ?: null,
            'trade_registry_no' => mb_substr((string)input('trade_registry_no'), 0, 30) ?: null,
            'efatura_prefix'    => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)input('efatura_prefix', 'EFT')), 0, 3)),
            'earsiv_prefix'     => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)input('earsiv_prefix', 'EAR')), 0, 3)),
            'paper_prefix'      => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)input('paper_prefix', 'KGT')), 0, 3)),
            'is_efatura_user'   => input('is_efatura_user') ? 1 : 0,
            'efatura_alias'     => mb_substr((string)input('efatura_alias'), 0, 190) ?: null,
        ];
    }

    public static function validate(array $d): array
    {
        $e = [];
        if ($d['title'] === '') {
            $e[] = 'Firma ünvanı zorunludur.';
        }
        if (!Validator::vknOrTckn($d['vkn'])) {
            $e[] = 'VKN (10 hane) veya TCKN (11 hane) geçersiz.';
        }
        if (!Validator::email($d['email'])) {
            $e[] = 'E-posta adresi geçersiz.';
        }
        if (!Validator::iban($d['iban'])) {
            $e[] = 'IBAN geçersiz.';
        }
        foreach (['efatura_prefix' => 'e-Fatura', 'earsiv_prefix' => 'e-Arşiv', 'paper_prefix' => 'Kağıt fatura'] as $k => $label) {
            if (strlen($d[$k]) !== 3) {
                $e[] = "$label seri ön eki 3 karakter olmalıdır.";
            }
        }
        if ($d['efatura_prefix'] === $d['earsiv_prefix']) {
            $e[] = 'e-Fatura ve e-Arşiv serileri farklı olmalıdır.';
        }
        return $e;
    }
}
