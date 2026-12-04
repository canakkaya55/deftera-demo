<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Crypto;
use App\Core\DB;
use App\Core\Installer;
use App\Services\EBelge\EBelgeService;

final class SettingsController
{
    public function company(): void
    {
        Auth::requireCompany();
        view('settings/company', ['title' => 'Firma Ayarları', 'c' => Auth::company()]);
    }

    public function companySave(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $data = CompanyController::collect();
        $errors = CompanyController::validate($data);
        if ($errors) {
            set_old($_POST);
            flash('danger', implode('<br>', array_map('e', $errors)), true);
            redirect('settings');
        }
        DB::update('companies', $data, 'id = ?', [$cid]);
        activity('Firma ayarları güncellendi');
        flash('success', 'Firma bilgileri güncellendi.');
        redirect('settings');
    }

    public function ebelge(): void
    {
        Auth::requireCompany();
        $c = Auth::company();
        view('settings/ebelge', ['title' => 'e-Belge Ayarları', 'c' => $c, 'providers' => EBelgeService::PROVIDERS]);
    }

    public function ebelgeSave(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $provider = (string)input('ebelge_provider');
        $data = [
            'ebelge_provider'  => isset(EBelgeService::PROVIDERS[$provider]) ? $provider : 'demo',
            'ebelge_username'  => mb_substr((string)input('ebelge_username'), 0, 120) ?: null,
            'ebelge_test_mode' => input('ebelge_test_mode') ? 1 : 0,
            'is_efatura_user'  => input('is_efatura_user') ? 1 : 0,
            'efatura_alias'    => mb_substr((string)input('efatura_alias'), 0, 190) ?: null,
        ];
        $pw = (string)($_POST['ebelge_password'] ?? '');
        if ($pw !== '') {
            $data['ebelge_password'] = Crypto::encrypt($pw);
        }
        DB::update('companies', $data, 'id = ?', [$cid]);
        activity('e-Belge ayarları güncellendi');
        flash('success', 'e-Belge ayarları kaydedildi.');
        redirect('settings/ebelge');
    }

    public function ebelgeTest(): void
    {
        require_post();
        Auth::requireCompany();
        $r = EBelgeService::provider(Auth::company())->testConnection();
        flash($r->success ? 'success' : 'danger', $r->message);
        redirect('settings/ebelge');
    }

    /** Kullanıcı yönetimi (yalnızca admin) */
    public function users(): void
    {
        Auth::requireAdmin();
        $users = DB::all('SELECT id, name, email, role, is_active, last_login_at, created_at FROM users ORDER BY name');
        $links = DB::all('SELECT user_id, company_id FROM user_companies');
        $map = [];
        foreach ($links as $l) {
            $map[$l['user_id']][] = (int)$l['company_id'];
        }
        $companies = DB::all('SELECT id, title FROM companies ORDER BY title');
        $edit = input_int('id') ? DB::one('SELECT id, name, email, role, is_active FROM users WHERE id = ?', [input_int('id')]) : null;
        view('settings/users', ['title' => 'Kullanıcılar', 'users' => $users, 'map' => $map, 'companies' => $companies, 'edit' => $edit]);
    }

    public function userSave(): void
    {
        require_post();
        Auth::requireAdmin();
        $id = input_int('id');
        $email = mb_strtolower((string)input('email'));
        $data = [
            'name'      => mb_substr((string)input('name'), 0, 120),
            'email'     => $email,
            'role'      => input('role') === 'admin' ? 'admin' : 'user',
            'is_active' => input('is_active') ? 1 : 0,
        ];
        $pw = (string)($_POST['password'] ?? '');
        $errors = [];
        if ($data['name'] === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Ad ve geçerli bir e-posta zorunludur.';
        }
        if (DB::val('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id])) {
            $errors[] = 'Bu e-posta başka bir kullanıcıda kayıtlı.';
        }
        if ((!$id && mb_strlen($pw) < 8) || ($pw !== '' && mb_strlen($pw) < 8)) {
            $errors[] = 'Şifre en az 8 karakter olmalıdır.';
        }
        if ($id === Auth::id() && ($data['role'] !== 'admin' || !$data['is_active'])) {
            $errors[] = 'Kendi yönetici yetkinizi kaldıramaz veya hesabınızı pasifleştiremezsiniz.';
        }
        if ($errors) {
            flash('danger', implode('<br>', array_map('e', $errors)), true);
            redirect('users', $id ? ['id' => $id] : []);
        }
        if ($pw !== '') {
            $data['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        DB::tx(function () use (&$id, $data) {
            if ($id) {
                DB::update('users', $data, 'id = ?', [$id]);
            } else {
                $data['created_at'] = now();
                $id = DB::insert('users', $data);
            }
            DB::exec('DELETE FROM user_companies WHERE user_id = ?', [$id]);
            foreach (array_unique(array_map('intval', (array)($_POST['companies'] ?? []))) as $cid) {
                if (DB::val('SELECT 1 FROM companies WHERE id = ?', [$cid])) {
                    DB::insert('user_companies', ['user_id' => $id, 'company_id' => $cid]);
                }
            }
        });
        activity('Kullanıcı kaydedildi', $email);
        flash('success', 'Kullanıcı kaydedildi.');
        redirect('users');
    }

    public function activity(): void
    {
        Auth::requireLogin();
        $where = Auth::isAdmin() ? '1=1' : 'a.user_id = ?';
        $params = Auth::isAdmin() ? [] : [Auth::id()];
        $total = (int)DB::val("SELECT COUNT(*) FROM activity_log a WHERE $where", $params);
        $pg = paginate($total, 50);
        $rows = DB::all(
            "SELECT a.*, u.name AS user_name, c.title AS company FROM activity_log a
             LEFT JOIN users u ON u.id = a.user_id LEFT JOIN companies c ON c.id = a.company_id
             WHERE $where ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}",
            $params
        );
        view('settings/activity', ['title' => 'İşlem Geçmişi', 'rows' => $rows, 'pg' => $pg]);
    }

    public function resetDemo(): void
    {
        require_post();
        Auth::requireAdmin();
        if (!config('demo_mode')) {
            abort(403, 'Demo modu kapalı.');
        }
        Installer::reset();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Demo verileri sıfırlandı. Tekrar giriş yapın.');
        redirect('login');
    }
}
