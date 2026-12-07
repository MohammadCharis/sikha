<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        $session = session();
        if ($session->get('user_id')) {
            return redirect()->to(dashboard_url_for_role((string) $session->get('role')));
        }

        $errors   = [];
        $username = '';

        if (strtolower($this->request->getMethod()) === 'post') {
            $username = trim((string) $this->request->getPost('username'));
            $password = (string) $this->request->getPost('password');

            if ($username === '') {
                $errors['username'] = 'Username tidak boleh kosong.';
            } elseif (str_contains($username, ' ')) {
                $errors['username'] = 'Username tidak boleh menggunakan spasi.';
            } elseif (! preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                $errors['username'] = 'Username tidak boleh mengandung karakter khusus.';
            } elseif (strlen($username) < 5) {
                $errors['username'] = 'Username minimal terdiri dari 5 karakter.';
            }

            if ($password === '') {
                $errors['password'] = 'Password tidak boleh kosong.';
            } elseif (strlen($password) < 8) {
                $errors['password'] = 'Password minimal terdiri dari 8 karakter.';
            } elseif (preg_match('/\s/', $password)) {
                $errors['password'] = 'Password tidak boleh menggunakan spasi.';
            } elseif (! preg_match('/[0-9]/', $password)) {
                $errors['password'] = 'Password harus mengandung minimal 1 angka.';
            } elseif (! preg_match('/[a-zA-Z]/', $password)) {
                $errors['password'] = 'Password harus mengandung minimal 1 huruf.';
            }

            if (! $errors) {
                $attempts = $session->get('login_attempts') ?? ['count' => 0, 'since' => time()];
                if ((time() - (int) $attempts['since']) > 300) {
                    $attempts = ['count' => 0, 'since' => time()];
                }

                if ((int) $attempts['count'] >= 10) {
                    $errors['auth'] = 'Terlalu banyak percobaan login. Coba lagi beberapa menit lagi.';
                } else {
                    $userModel = new UserModel();
                    $users     = $userModel->where('username', $username)->findAll();
                    if (count($users) > 1) {
                        $errors['auth'] = 'Username tidak unik. Hubungi administrator.';
                    } else {
                        $user = $users[0] ?? null;
                        if ($user && password_verify($password, (string) $user['password'])) {
                            if ((int) $user['is_active'] === 1) {
                                $session->regenerate(true);
                                $session->remove('login_attempts');
                                $session->set([
                                    'user_id'  => $user['id'],
                                    'username' => $user['username'],
                                    'role'     => $user['role'],
                                    'nama'     => $user['nama'],
                                ]);

                                $update = ['last_login' => date('Y-m-d H:i:s')];
                                if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
                                    $update['password'] = password_hash($password, PASSWORD_DEFAULT);
                                }
                                $userModel->update($user['id'], $update);
                                (new AuditLogModel())->log('LOGIN', 'User login berhasil');

                                return redirect()->to(dashboard_url_for_role((string) $user['role']));
                            }
                            $errors['auth'] = 'Akun Anda tidak aktif.';
                        } else {
                            $attempts['count'] = (int) $attempts['count'] + 1;
                            $session->set('login_attempts', $attempts);
                            $errors['auth'] = 'Username atau password salah.';
                        }
                    }
                }
            }
        }

        return view('auth/login', [
            'title'    => 'Login - Sikha',
            'errors'   => $errors,
            'username' => $username,
        ]);
    }

    public function logout()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('login'));
        }
        $session = session();
        if ($session->get('user_id')) {
            (new AuditLogModel())->log('LOGOUT', 'User logout');
        }
        $session->destroy();

        return redirect()->to(site_url('login'));
    }
}
