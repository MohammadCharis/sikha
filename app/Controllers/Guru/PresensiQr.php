<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class PresensiQr extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
// Ambil kelas wali guru ini
$stmt = $pdo->prepare("SELECT id, nama FROM kelas WHERE wali_kelas_id = ? LIMIT 1");
$stmt->execute([session()->get('user_id')]);
$kelas = $stmt->fetch();

if (!$kelas) {
    die("<div style='padding:2rem;text-align:center;color:var(--color-error);font-weight:500;'>Anda belum terdaftar sebagai wali kelas.</div>");
}

// Ambil data presensi hari ini untuk kelas ini saja
$today = date('Y-m-d');
$scanHariIni = $pdo->prepare("
    SELECT p.*, s.nama, s.nis, s.jenis_kelamin, k.nama as nama_kelas
    FROM presensi p
    JOIN siswa s ON p.siswa_id = s.id
    JOIN kelas k ON s.kelas_id = k.id
    WHERE p.tanggal = ? AND s.kelas_id = ?
    ORDER BY p.created_at DESC
");
$scanHariIni->execute([$today, $kelas['id']]);
$scanList = $scanHariIni->fetchAll();
$totalScan = count($scanList);


        return view('guru/presensi_qr', [
            'title' => 'Scan QR - Sikha',
            'pageTitle' => 'Scan QR',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


