<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Kelas extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
    // csrf handled by CI4 filter
    if ($request->getPost('action') === 'add' || $request->getPost('action') === 'edit') {
        $nama = post_str('nama', 100);
        $wali_kelas_id = post_str('wali_kelas_id', 36) ?: null;
        if ($nama === '') { session()->setFlashdata('error', 'Nama kelas wajib diisi.'); return redirect()->back(); }
        if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $nama)) { session()->setFlashdata('error', 'Nama kelas tidak boleh mengandung karakter khusus.'); return redirect()->back(); }
        $duplicate = $pdo->prepare('SELECT id FROM kelas WHERE nama = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$nama, post_str('id', 36)]);
        if ($duplicate->fetchColumn()) { session()->setFlashdata('error', 'Nama kelas sudah digunakan.'); return redirect()->back(); }
        if ($wali_kelas_id) {
            $guru = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'GURU' AND is_active = 1");
            $guru->execute([$wali_kelas_id]);
            if (!$guru->fetchColumn()) { session()->setFlashdata('error', 'Wali kelas tidak valid.'); return redirect()->back(); }
            $kelasLain = $pdo->prepare('SELECT id FROM kelas WHERE wali_kelas_id = ? AND id <> ? LIMIT 1');
            $kelasLain->execute([$wali_kelas_id, post_str('id', 36)]);
            if ($kelasLain->fetchColumn()) { session()->setFlashdata('error', 'Guru tersebut sudah menjadi wali kelas lain.'); return redirect()->back(); }
        }

        if ($request->getPost('action') === 'add') {
            $stmt = $pdo->prepare("INSERT INTO kelas (id, nama, wali_kelas_id) VALUES (UUID(), ?, ?)");
            $stmt->execute([$nama, $wali_kelas_id]);
            log_audit( 'CREATE_KELAS', "Menambah kelas $nama");
            session()->setFlashdata('success', "Kelas $nama berhasil ditambahkan.");
        } else {
            $id = post_str('id', 36);
            $stmt = $pdo->prepare("UPDATE kelas SET nama = ?, wali_kelas_id = ? WHERE id = ?");
            $stmt->execute([$nama, $wali_kelas_id, $id]);
            log_audit( 'UPDATE_KELAS', "Mengubah kelas $nama");
            session()->setFlashdata('success', "Kelas $nama berhasil diperbarui.");
        }
        return redirect()->to(site_url('admin/kelas'));
    }
    if ($request->getPost('action') === 'delete') {
        $id = post_str('id', 36);
        $count = $pdo->prepare('SELECT COUNT(*) FROM siswa WHERE kelas_id = ?');
        $count->execute([$id]);
        if ((int)$count->fetchColumn() > 0) { session()->setFlashdata('error', 'Kelas yang masih memiliki siswa tidak dapat dihapus.'); return redirect()->back(); }
        $pdo->prepare("DELETE FROM kelas WHERE id = ?")->execute([$id]);
        log_audit( 'DELETE_KELAS', 'Menghapus kelas');
        session()->setFlashdata('success', 'Kelas berhasil dihapus.');
        return redirect()->to(site_url('admin/kelas'));
    }
}

$kelasList = $pdo->query("SELECT k.*, k.nama as nama, k.wali_kelas_id, u.nama as wali_kelas_nama, (SELECT COUNT(*) FROM siswa WHERE kelas_id = k.id) as jumlah_siswa FROM kelas k LEFT JOIN users u ON k.wali_kelas_id = u.id ORDER BY k.nama")->fetchAll();
$guruList = $pdo->query("SELECT id, nama FROM users WHERE role = 'GURU' AND is_active = 1 ORDER BY nama")->fetchAll();
$totalKelas = count($kelasList);

        return view('admin/kelas', [
            'title' => 'Data Kelas - Sikha',
            'pageTitle' => 'Data Kelas',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


