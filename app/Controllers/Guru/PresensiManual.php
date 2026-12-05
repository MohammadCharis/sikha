<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class PresensiManual extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
// Guru hanya boleh mengelola kelas yang menjadi tanggung jawabnya.
$kelasStmt = $pdo->prepare("SELECT id, nama FROM kelas WHERE wali_kelas_id = ? ORDER BY nama");
$kelasStmt->execute([session()->get('user_id')]);
$allKelas = $kelasStmt->fetchAll();

// Cek apakah guru ini adalah wali kelas
$waliKelasStmt = $pdo->prepare("SELECT id, nama FROM kelas WHERE wali_kelas_id = ? LIMIT 1");
$waliKelasStmt->execute([session()->get('user_id')]);
$waliKelas = $waliKelasStmt->fetch();
$waliKelasId = $waliKelas ? $waliKelas['id'] : null;
$waliKelasNama = $waliKelas ? $waliKelas['nama'] : null;

// Ambil kelas yang dipilih (default: kelas wali jika ada)
$selectedKelasId = get_str('kelas_id', 36) ?: ($waliKelasId ?? ($allKelas[0]['id'] ?? ''));

// Ambil data kelas yang dipilih
$kelas = null;
foreach ($allKelas as $k) {
    if ($k['id'] === $selectedKelasId) {
        $kelas = $k;
        break;
    }
}

if (!$kelas) {
    die("<div style='padding:2rem;text-align:center;color:var(--color-error);font-weight:500;'>Tidak ada kelas tersedia.</div>");
}

$today = date('Y-m-d');
$nowTime = date('H:i:s');

// Handle bulk save
if (strtolower($request->getMethod()) === 'post' && $request->getPost('presensi_data') !== null) {
    // csrf handled by CI4 filter
    $rawPresensi = is_string($request->getPost('presensi_data') ?? null) ? $request->getPost('presensi_data') : '';
    $presensiData = json_decode($rawPresensi, true);

    $stmt = $pdo->query("SELECT id FROM tahun_ajaran WHERE is_active = 1 LIMIT 1");
    $tahun_ajaran = $stmt->fetch();
    $tahun_ajaran_id = $tahun_ajaran ? $tahun_ajaran['id'] : null;
    if (!$tahun_ajaran_id) { session()->setFlashdata('error', 'Tahun ajaran aktif belum diatur.'); return redirect()->back(); }

    $allowedStatuses = ['HADIR', 'TERLAMBAT', 'IZIN', 'SAKIT', 'ALFA'];
    $allowedStudents = $pdo->prepare('SELECT id FROM siswa WHERE id = ? AND kelas_id = ? AND is_active = 1');

    $pdo->beginTransaction();
    try {
        if (is_array($presensiData)) foreach ($presensiData as $item) {
            if (!is_array($item)) continue;
            $siswa_id = $item['siswa_id'] ?? null;
            $status = $item['status'] ?? 'HADIR';
            $rawKeterangan = $item['keterangan'] ?? '';
            $keterangan = is_string($rawKeterangan) ? trim($rawKeterangan) : '';
            $keterangan = function_exists('mb_substr') ? mb_substr($keterangan, 0, 500) : substr($keterangan, 0, 500);

            if (!is_string($siswa_id) || !in_array($status, $allowedStatuses, true)) continue;
            $allowedStudents->execute([$siswa_id, $kelas['id']]);
            if (!$allowedStudents->fetchColumn()) continue;

            $stmt = $pdo->prepare("SELECT id FROM presensi WHERE siswa_id = ? AND tanggal = ?");
            $stmt->execute([$siswa_id, $today]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE presensi SET status = ?, keterangan = ?, metode = 'manual' WHERE id = ?");
                $stmt->execute([$status, $keterangan ?: null, $existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO presensi (id, siswa_id, kelas_id, tahun_ajaran_id, tanggal, status, keterangan, jam_datang, metode) VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, 'manual')");
                $stmt->execute([$siswa_id, $kelas['id'], $tahun_ajaran_id, $today, $status, $keterangan ?: null, $nowTime]);
            }
        }

    // Set semua siswa yang belum ada presensi ke HADIR
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO presensi (id, siswa_id, kelas_id, tahun_ajaran_id, tanggal, status, metode, jam_datang)
        SELECT UUID(), s.id, s.kelas_id, ?, ?, 'HADIR', 'manual', ?
        FROM siswa s
        LEFT JOIN presensi p ON s.id = p.siswa_id AND p.tanggal = ?
        WHERE s.kelas_id = ? AND s.is_active = 1 AND p.id IS NULL
    ");
        $stmt->execute([$tahun_ajaran_id, $today, $nowTime, $today, $kelas['id']]);
        log_audit( 'PRESENSI_MANUAL', 'Menyimpan presensi manual', ['kelas_id' => $kelas['id'], 'tanggal' => $today]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Gagal menyimpan presensi manual: ' . $e->getMessage());
        http_response_code(500);
        exit('Presensi gagal disimpan. Silakan coba lagi.');
    }

    redirect(base_url('guru/presensi_manual.php?kelas_id=' . rawurlencode($kelas['id'])));
}

// Ambil data siswa dengan status presensi hari ini
$siswaList = $pdo->prepare("
    SELECT s.id, s.nama, s.nis, p.status, p.keterangan
    FROM siswa s
    LEFT JOIN presensi p ON s.id = p.siswa_id AND p.tanggal = ?
    WHERE s.kelas_id = ? AND s.is_active = 1
    ORDER BY s.nama
");
$siswaList->execute([$today, $kelas['id']]);
$siswaList = $siswaList->fetchAll();

$totalSiswa = count($siswaList);


        return view('guru/presensi_manual', [
            'title' => 'Presensi Manual - Sikha',
            'pageTitle' => 'Presensi Manual',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


