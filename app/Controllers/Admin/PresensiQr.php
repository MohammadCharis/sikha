<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PresensiQr extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
// Ambil data presensi hari ini untuk sidebar
$today = date('Y-m-d');
$scanHariIni = $pdo->prepare("
    SELECT p.*, s.nama, s.nis, s.jenis_kelamin, k.nama as nama_kelas
    FROM presensi p
    JOIN siswa s ON p.siswa_id = s.id
    JOIN kelas k ON s.kelas_id = k.id
    WHERE p.tanggal = ?
    ORDER BY p.created_at DESC
");
$scanHariIni->execute([$today]);
$scanList = $scanHariIni->fetchAll();
$totalScan = count($scanList);


        return view('admin/presensi_qr', [
            'title' => 'Scan QR - Sikha',
            'pageTitle' => 'Scan QR',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


