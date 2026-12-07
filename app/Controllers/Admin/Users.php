<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\UserModel;

class Users extends BaseController
{
    public function index()
    {
        $request    = $this->request;
        $session    = session();
        $userModel  = new UserModel();
        $kelasModel = new KelasModel();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'add' || $action === 'edit') {
                $username = post_str('username', 100);
                $nama     = post_str('nama', 150);
                $role     = post_str('role', 10);
                $isActive = $request->getPost('is_active') !== null ? 1 : 0;

                if ($nama === '') {
                    $session->setFlashdata('error', 'Nama lengkap tidak boleh kosong.');

                    return redirect()->back();
                }
                if ($username === '') {
                    $session->setFlashdata('error', 'Username tidak boleh kosong.');

                    return redirect()->back();
                }
                if (str_contains($username, ' ')) {
                    $session->setFlashdata('error', 'Username tidak boleh menggunakan spasi.');

                    return redirect()->back();
                }
                if (! preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                    $session->setFlashdata('error', 'Username tidak boleh mengandung karakter khusus.');

                    return redirect()->back();
                }
                if (strlen($username) < 5) {
                    $session->setFlashdata('error', 'Username minimal terdiri dari 5 karakter.');

                    return redirect()->back();
                }
                if (! in_array($role, ['ADMIN', 'GURU'], true)) {
                    $session->setFlashdata('error', 'Role pengguna tidak valid.');

                    return redirect()->back();
                }

                $id = post_str('id', 36);
                if ($userModel->usernameExists($username, $id ?: null)) {
                    $session->setFlashdata('error', 'Username sudah digunakan.');

                    return redirect()->back();
                }

                if ($action === 'add') {
                    $plainPassword = (string) ($request->getPost('password') ?? '');
                    if ($plainPassword === '') {
                        $session->setFlashdata('error', 'Password tidak boleh kosong.');

                        return redirect()->back();
                    }
                    if (strlen($plainPassword) < 8) {
                        $session->setFlashdata('error', 'Password minimal terdiri dari 8 karakter.');

                        return redirect()->back();
                    }
                    if (! preg_match('/[0-9]/', $plainPassword)) {
                        $session->setFlashdata('error', 'Password harus mengandung minimal 1 angka.');

                        return redirect()->back();
                    }
                    if (! preg_match('/[a-zA-Z]/', $plainPassword)) {
                        $session->setFlashdata('error', 'Password harus mengandung minimal 1 huruf.');

                        return redirect()->back();
                    }
                    if (str_contains($plainPassword, ' ')) {
                        $session->setFlashdata('error', 'Password tidak boleh menggunakan spasi.');

                        return redirect()->back();
                    }

                    $userModel->insert([
                        'username'  => $username,
                        'password'  => password_hash($plainPassword, PASSWORD_DEFAULT),
                        'role'      => $role,
                        'nama'      => $nama,
                        'is_active' => $isActive,
                    ]);
                    log_audit('CREATE_USER', "Menambah user {$username}");
                    $session->setFlashdata('success', "Pengguna {$username} berhasil ditambahkan.");
                } else {
                    if ($id === '') {
                        $session->setFlashdata('error', 'Pengguna tidak ditemukan.');

                        return redirect()->back();
                    }
                    if ($id === $session->get('user_id') && (! $isActive || $role !== 'ADMIN')) {
                        $session->setFlashdata('error', 'Anda tidak dapat menonaktifkan atau menurunkan peran akun sendiri.');

                        return redirect()->back();
                    }
                    if (! $isActive || $role !== 'GURU') {
                        if ($kelasModel->where('wali_kelas_id', $id)->first()) {
                            $session->setFlashdata('error', 'Lepaskan pengguna dari wali kelas sebelum mengubah peran atau menonaktifkannya.');

                            return redirect()->back();
                        }
                    }

                    $data        = ['username' => $username, 'role' => $role, 'nama' => $nama, 'is_active' => $isActive];
                    $newPassword = (string) ($request->getPost('password') ?? '');
                    if ($newPassword !== '') {
                        if (strlen($newPassword) < 8) {
                            $session->setFlashdata('error', 'Password minimal terdiri dari 8 karakter.');

                            return redirect()->back();
                        }
                        if (! preg_match('/[0-9]/', $newPassword)) {
                            $session->setFlashdata('error', 'Password harus mengandung minimal 1 angka.');

                            return redirect()->back();
                        }
                        if (! preg_match('/[a-zA-Z]/', $newPassword)) {
                            $session->setFlashdata('error', 'Password harus mengandung minimal 1 huruf.');

                            return redirect()->back();
                        }
                        if (str_contains($newPassword, ' ')) {
                            $session->setFlashdata('error', 'Password tidak boleh menggunakan spasi.');

                            return redirect()->back();
                        }
                        $data['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
                    }

                    $userModel->update($id, $data);
                    log_audit('UPDATE_USER', "Mengubah user {$username}");
                    $session->setFlashdata('success', "Pengguna {$username} berhasil diperbarui.");
                }

                return redirect()->to(site_url('admin/users'));
            }

            if ($action === 'delete') {
                $id   = post_str('id', 36);
                $user = $userModel->select('id, username, role')->find($id);
                if (! $user) {
                    $session->setFlashdata('error', 'Pengguna tidak ditemukan.');

                    return redirect()->back();
                }
                if ($id === $session->get('user_id')) {
                    $session->setFlashdata('error', 'Anda tidak dapat menghapus akun sendiri.');

                    return redirect()->back();
                }
                if ($kelasModel->where('wali_kelas_id', $id)->first()) {
                    $session->setFlashdata('error', 'Lepaskan pengguna dari wali kelas sebelum menghapusnya.');

                    return redirect()->back();
                }
                if ($user['role'] === 'ADMIN' && $userModel->countActiveAdmins() <= 1) {
                    $session->setFlashdata('error', 'Tidak dapat menghapus admin aktif terakhir.');

                    return redirect()->back();
                }

                $userModel->delete($id);
                log_audit('DELETE_USER', "Menghapus user {$user['username']}");
                $session->setFlashdata('success', "Pengguna {$user['username']} berhasil dihapus.");

                return redirect()->to(site_url('admin/users'));
            }
        }

        return view('admin/users', [
            'title'     => 'Data Pengguna - Sikha',
            'pageTitle' => 'Data Pengguna',
            'userList'  => $userModel->orderBy('created_at', 'DESC')->findAll(),
        ]);
    }
}
