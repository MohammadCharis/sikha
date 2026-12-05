<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Siswa extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
$siswaListRedirect = function() use ($request) {
    $search = post_str('filter_search', 100);
    $kelasId = post_str('filter_kelas_id', 36);
    $page = max(1, (int)($request->getPost('filter_page') ?? 1));
    $params = [];
    if ($search !== '') $params['search'] = $search;
    if ($kelasId !== '') $params['kelas_id'] = $kelasId;
    if ($page > 1) $params['page'] = (string)$page;
    return redirect()->to(site_url('admin/siswa') . ($params ? '?' . http_build_query($params) : ''));
};

if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
    // csrf handled by CI4 filter
    if (in_array($request->getPost('action'), ['add', 'edit'])) {
        $nis = post_str('nis', 50); $nama = post_str('nama', 150); $kelas_id = post_str('kelas_id', 36);
        $jk = post_str('jenis_kelamin', 20);
        $tempat_lahir = post_str('tempat_lahir', 100) ?: null;
        $tanggal_lahir = post_str('tanggal_lahir', 10) ?: null;
        $alamat = post_str('alamat', 5000) ?: null;

        if ($nama === '') { session()->setFlashdata('error', 'Nama lengkap siswa tidak boleh kosong.'); return redirect()->back(); }
        if (preg_match('/[0-9]/', $nama)) { session()->setFlashdata('error', 'Nama siswa tidak boleh mengandung angka.'); return redirect()->back(); }
        if (!preg_match("/^[a-zA-Z\s\.\'\-]+$/", $nama)) { session()->setFlashdata('error', 'Nama siswa tidak boleh mengandung karakter khusus.'); return redirect()->back(); }

        if ($nis === '') { session()->setFlashdata('error', 'NIS tidak boleh kosong.'); return redirect()->back(); }
        if (!ctype_digit($nis)) { session()->setFlashdata('error', 'NIS harus berupa angka.'); return redirect()->back(); }
        if (str_contains($nis, ' ')) { session()->setFlashdata('error', 'NIS tidak boleh menggunakan spasi.'); return redirect()->back(); }

        if ($jk === '' || !in_array($jk, ['LAKI_LAKI', 'PEREMPUAN'], true)) { session()->setFlashdata('error', 'Jenis kelamin wajib dipilih.'); return redirect()->back(); }
        if ($kelas_id === '') { session()->setFlashdata('error', 'Kelas wajib dipilih.'); return redirect()->back(); }

        $duplicate = $pdo->prepare('SELECT id FROM siswa WHERE nis = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$nis, post_str('id', 36)]);
        if ($duplicate->fetchColumn()) { session()->setFlashdata('error', 'NIS sudah digunakan.'); return redirect()->back(); }

        if ($tanggal_lahir && !is_valid_date($tanggal_lahir)) { session()->setFlashdata('error', 'Tanggal lahir tidak valid.'); return redirect()->back(); }
        $kelasCheck = $pdo->prepare('SELECT id FROM kelas WHERE id = ?');
        $kelasCheck->execute([$kelas_id]);
        if (!$kelasCheck->fetchColumn()) { session()->setFlashdata('error', 'Kelas tidak ditemukan.'); return redirect()->back(); }

        $is_active = $request->getPost('is_active') !== null ? 1 : 0;

        if ($request->getPost('action') === 'add') {
            $qr = bin2hex(random_bytes(20));
            $stmt = $pdo->prepare("INSERT INTO siswa (id, nis, nama, kelas_id, qr_code, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, is_active) VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nis, $nama, $kelas_id, $qr, $jk, $tempat_lahir, $tanggal_lahir, $alamat, $is_active]);
            log_audit( 'CREATE_SISWA', "Menambah siswa $nama");
            session()->setFlashdata('success', "Siswa $nama berhasil ditambahkan.");
        } else {
            $id = post_str('id', 36);
            if ($id === '') { session()->setFlashdata('error', 'Siswa tidak ditemukan.'); return redirect()->back(); }
            $stmt = $pdo->prepare("UPDATE siswa SET nis=?, nama=?, kelas_id=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, alamat=?, is_active=? WHERE id=?");
            $stmt->execute([$nis, $nama, $kelas_id, $jk, $tempat_lahir, $tanggal_lahir, $alamat, $is_active, $id]);
            log_audit( 'UPDATE_SISWA', "Mengubah siswa $nama");
            session()->setFlashdata('success', "Data siswa $nama berhasil diperbarui.");
        }
        return $siswaListRedirect();
    }
    if ($request->getPost('action') === 'delete') {
        $id = post_str('id', 36);
        $target = $pdo->prepare('SELECT id, nama FROM siswa WHERE id = ? LIMIT 1');
        $target->execute([$id]);
        $siswa = $target->fetch();
        if (!$siswa) { session()->setFlashdata('error', 'Siswa tidak ditemukan.'); return redirect()->back(); }
        $presensi = $pdo->prepare('SELECT id FROM presensi WHERE siswa_id = ? LIMIT 1');
        $presensi->execute([$id]);
        if ($presensi->fetchColumn()) { session()->setFlashdata('error', 'Siswa tidak dapat dihapus karena memiliki riwayat presensi. Nonaktifkan siswa dari form edit jika diperlukan.'); return redirect()->back(); }
        $pdo->prepare('DELETE FROM siswa WHERE id = ?')->execute([$id]);
        log_audit( 'DELETE_SISWA', "Menghapus siswa {$siswa['nama']}");
        session()->setFlashdata('success', "Siswa {$siswa['nama']} berhasil dihapus.");
        return $siswaListRedirect();
    }
    if ($request->getPost('action') === 'reset_qr') {
        $qr = bin2hex(random_bytes(20));
        $pdo->prepare("UPDATE siswa SET qr_code = ? WHERE id = ?")->execute([$qr, post_str('id', 36)]);
        log_audit( 'RESET_QR_SISWA', 'Reset QR siswa');
        session()->setFlashdata('success', 'Kode QR siswa berhasil diperbarui.');
        return $siswaListRedirect();
    }
}

// Pencarian & filter
$search = get_str('search', 100);
$filterKelas = get_str('kelas_id', 36);
$where = "1=1";
$params = [];
if ($search) {
    $where .= " AND (s.nama LIKE ? OR s.nis LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterKelas) {
    $where .= " AND s.kelas_id = ?";
    $params[] = $filterKelas;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE $where");
$countStmt->execute($params);
$totalSiswa = (int)$countStmt->fetchColumn();

// Pagination: 25 baris per halaman agar DOM tetap ringan.
$perPage = 25;
$totalPages = max(1, (int)ceil($totalSiswa / $perPage));
$page = min(max(1, (int)($request->getGet('page') ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;

$siswaList = $pdo->prepare("SELECT s.*, k.nama as nama_kelas FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE $where ORDER BY s.nama LIMIT $perPage OFFSET $offset");
$siswaList->execute($params);
$siswaList = $siswaList->fetchAll();

$kelasList = $pdo->query("SELECT id, nama as nama_kelas FROM kelas ORDER BY nama")->fetchAll();
$firstRow = $totalSiswa > 0 ? $offset + 1 : 0;
$lastRow = min($offset + $perPage, $totalSiswa);

$pageParams = [];
if ($search !== '') $pageParams['search'] = $search;
if ($filterKelas !== '') $pageParams['kelas_id'] = $filterKelas;
$pageBase = ($pageParams ? '?' . http_build_query($pageParams) . '&page=' : '?page=');

        return view('admin/siswa', [
            'title' => 'Data Siswa - Sikha',
            'pageTitle' => 'Data Siswa',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


