<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Users extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
    // csrf handled by CI4 filter
    if ($request->getPost('action') === 'add' || $request->getPost('action') === 'edit') {
        $username = post_str('username', 100);
        $nama = post_str('nama', 150);
        $role = post_str('role', 10);
        $is_active = $request->getPost('is_active') !== null ? 1 : 0;
        if ($nama === '') { session()->setFlashdata('error', 'Nama lengkap tidak boleh kosong.'); return redirect()->back(); }
        if ($username === '') { session()->setFlashdata('error', 'Username tidak boleh kosong.'); return redirect()->back(); }
        if (str_contains($username, ' ')) { session()->setFlashdata('error', 'Username tidak boleh menggunakan spasi.'); return redirect()->back(); }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) { session()->setFlashdata('error', 'Username tidak boleh mengandung karakter khusus.'); return redirect()->back(); }
        if (strlen($username) < 5) { session()->setFlashdata('error', 'Username minimal terdiri dari 5 karakter.'); return redirect()->back(); }
        if (!in_array($role, ['ADMIN', 'GURU'], true)) { session()->setFlashdata('error', 'Role pengguna tidak valid.'); return redirect()->back(); }

        $duplicate = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$username, post_str('id', 36)]);
        if ($duplicate->fetchColumn()) { session()->setFlashdata('error', 'Username sudah digunakan.'); return redirect()->back(); }

        if ($request->getPost('action') === 'add') {
            $plainPassword = is_string($request->getPost('password') ?? null) ? $request->getPost('password') : '';
            if ($plainPassword === '') { session()->setFlashdata('error', 'Password tidak boleh kosong.'); return redirect()->back(); }
            if (strlen($plainPassword) < 8) { session()->setFlashdata('error', 'Password minimal terdiri dari 8 karakter.'); return redirect()->back(); }
            if (!preg_match('/[0-9]/', $plainPassword)) { session()->setFlashdata('error', 'Password harus mengandung minimal 1 angka.'); return redirect()->back(); }
            if (!preg_match('/[a-zA-Z]/', $plainPassword)) { session()->setFlashdata('error', 'Password harus mengandung minimal 1 huruf.'); return redirect()->back(); }
            if (str_contains($plainPassword, ' ')) { session()->setFlashdata('error', 'Password tidak boleh menggunakan spasi.'); return redirect()->back(); }
            $password = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (id, username, password, role, nama, is_active) VALUES (UUID(), ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $role, $nama, $is_active]);
            log_audit( 'CREATE_USER', "Menambah user $username");
            session()->setFlashdata('success', "Pengguna $username berhasil ditambahkan.");
        } else {
            $id = post_str('id', 36);
            if ($id === '') { session()->setFlashdata('error', 'Pengguna tidak ditemukan.'); return redirect()->back(); }
            if ($id === session()->get('user_id') && (!$is_active || $role !== 'ADMIN')) {
                session()->setFlashdata('error', 'Anda tidak dapat menonaktifkan atau menurunkan peran akun sendiri.'); return redirect()->back();
            }
            if (!$is_active || $role !== 'GURU') {
                $wali = $pdo->prepare('SELECT id FROM kelas WHERE wali_kelas_id = ? LIMIT 1');
                $wali->execute([$id]);
                if ($wali->fetchColumn()) { session()->setFlashdata('error', 'Lepaskan pengguna dari wali kelas sebelum mengubah peran atau menonaktifkannya.'); return redirect()->back(); }
            }
            $newPassword = is_string($request->getPost('password') ?? null) ? $request->getPost('password') : '';
            if ($newPassword !== '') {
                if (strlen($newPassword) < 8) { session()->setFlashdata('error', 'Password minimal terdiri dari 8 karakter.'); return redirect()->back(); }
                if (!preg_match('/[0-9]/', $newPassword)) { session()->setFlashdata('error', 'Password harus mengandung minimal 1 angka.'); return redirect()->back(); }
                if (!preg_match('/[a-zA-Z]/', $newPassword)) { session()->setFlashdata('error', 'Password harus mengandung minimal 1 huruf.'); return redirect()->back(); }
                if (str_contains($newPassword, ' ')) { session()->setFlashdata('error', 'Password tidak boleh menggunakan spasi.'); return redirect()->back(); }
                $password = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ?, nama = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$username, $password, $role, $nama, $is_active, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ?, nama = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$username, $role, $nama, $is_active, $id]);
            }
            log_audit( 'UPDATE_USER', "Mengubah user $username");
            session()->setFlashdata('success', "Pengguna $username berhasil diperbarui.");
        }
        return redirect()->to(site_url('admin/users'));
    }
    if ($request->getPost('action') === 'delete') {
        $id = post_str('id', 36);
        $target = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ? LIMIT 1');
        $target->execute([$id]);
        $user = $target->fetch();
        if (!$user) { session()->setFlashdata('error', 'Pengguna tidak ditemukan.'); return redirect()->back(); }
        if ($id === session()->get('user_id')) { session()->setFlashdata('error', 'Anda tidak dapat menghapus akun sendiri.'); return redirect()->back(); }
        $wali = $pdo->prepare('SELECT id FROM kelas WHERE wali_kelas_id = ? LIMIT 1');
        $wali->execute([$id]);
        if ($wali->fetchColumn()) { session()->setFlashdata('error', 'Lepaskan pengguna dari wali kelas sebelum menghapusnya.'); return redirect()->back(); }
        if ($user['role'] === 'ADMIN') {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'ADMIN' AND is_active = 1")->fetchColumn();
            if ($adminCount <= 1) { session()->setFlashdata('error', 'Tidak dapat menghapus admin aktif terakhir.'); return redirect()->back(); }
        }
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        log_audit( 'DELETE_USER', "Menghapus user {$user['username']}");
        session()->setFlashdata('success', "Pengguna {$user['username']} berhasil dihapus.");
        return redirect()->to(site_url('admin/users'));
    }
}

$userList = $pdo->query("SELECT *, nama FROM users ORDER BY created_at DESC")->fetchAll();

        return view('admin/users', [
            'title' => 'Data Pengguna - Sikha',
            'pageTitle' => 'Data Pengguna',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


