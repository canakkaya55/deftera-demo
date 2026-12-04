<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\DB;

final class AuthController
{
    public function login(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        $error = null;
        if (is_post()) {
            Csrf::verify();
            $result = Auth::attempt((string)input('email'), (string)($_POST['password'] ?? ''));
            if ($result === true) {
                redirect('dashboard');
            }
            $error = $result;
        }
        view('auth/login', ['title' => 'Giriş', 'error' => $error, 'email' => (string)input('email', '')], 'layouts/auth');
    }

    public function logout(): void
    {
        require_post();
        Auth::logout();
        session_start();
        flash('success', 'Güvenli şekilde çıkış yaptınız.');
        redirect('login');
    }

    public function profile(): void
    {
        Auth::requireLogin();
        if (is_post()) {
            Csrf::verify();
            $user = DB::one('SELECT * FROM users WHERE id = ?', [Auth::id()]);
            $current = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $confirm = (string)($_POST['new_password_confirmation'] ?? '');
            $name = mb_substr((string)input('name'), 0, 120);

            if ($name === '') {
                flash('danger', 'Ad soyad boş olamaz.');
                redirect('profile');
            }
            $data = ['name' => $name];
            if ($new !== '') {
                if (!password_verify($current, $user['password_hash'])) {
                    flash('danger', 'Mevcut şifreniz hatalı.');
                    redirect('profile');
                }
                if (mb_strlen($new) < 8 || $new !== $confirm) {
                    flash('danger', 'Yeni şifre en az 8 karakter olmalı ve tekrarıyla eşleşmelidir.');
                    redirect('profile');
                }
                $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
            }
            DB::update('users', $data, 'id = ?', [Auth::id()]);
            activity('Profil güncellendi');
            flash('success', 'Profil bilgileriniz güncellendi.');
            redirect('profile');
        }
        view('auth/profile', ['title' => 'Profilim', 'user' => Auth::user()]);
    }
}
