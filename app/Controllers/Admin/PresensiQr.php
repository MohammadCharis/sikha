<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PresensiQr extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $today = date('Y-m-d');
        $scanList = $db->query(
            "SELECT p.*, s.nama, s.nis, s.jenis_kelamin, k.nama as nama_kelas
             FROM presensi p
             JOIN siswa s ON p.siswa_id = s.id
             JOIN kelas k ON s.kelas_id = k.id
             WHERE p.tanggal = ?
             ORDER BY p.created_at DESC",
            [$today]
        )->getResultArray();

        return view('admin/presensi_qr', [
            'title'     => 'Scan QR - Sikha',
            'pageTitle' => 'Scan QR',
            'scanList'  => $scanList,
            'totalScan' => count($scanList),
        ]);
    }
}