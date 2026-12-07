<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\UserModel;

class Profil extends BaseController
{
    public function index()
    {
        $session = session();
        $success = null;
        $error   = null;

        if (strtolower($this->request->getMethod()) === 'post') {
            $passwordLama       = (string) $this->request->getPost('password_lama');
            $passwordBaru       = (string) $this->request->getPost('password_baru');
            $passwordKonfirmasi = (string) $this->request->getPost('password_konfirmasi');

            $userModel = new UserModel();
            $user      = $userModel->find($session->get('user_id'));

            if (! $user || ! password_verify($passwordLama, (string) $user['password'])) {
                $error = 'Password lama tidak sesuai.';
            } elseif (strlen($passwordBaru) < 8) {
                $error = 'Password baru minimal 8 karakter.';
            } elseif (preg_match('/\s/', $passwordBaru)) {
                $error = 'Password baru tidak boleh menggunakan spasi.';
            } elseif (! preg_match('/[0-9]/', $passwordBaru)) {
                $error = 'Password baru harus mengandung minimal 1 angka.';
            } elseif (! preg_match('/[a-zA-Z]/', $passwordBaru)) {
                $error = 'Password baru harus mengandung minimal 1 huruf.';
            } elseif ($passwordBaru !== $passwordKonfirmasi) {
                $error = 'Konfirmasi password tidak cocok.';
            } else {
                $userModel->update($user['id'], ['password' => password_hash($passwordBaru, PASSWORD_DEFAULT)]);
                $session->regenerate(true);
                (new AuditLogModel())->log('GANTI_PASSWORD', 'User mengganti password');
                $success = 'Password berhasil diubah.';
            }
        }

        return view('profil', [
            'title'     => 'Profil - Sikha',
            'pageTitle' => 'Profil',
            'error'     => $error,
            'success'   => $success,
        ]);
    }
}
