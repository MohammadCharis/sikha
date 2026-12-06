<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class PresensiQr extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $userId = (string) session()->get('user_id');
        $kelas = $db->table('kelas')->select('id, nama')->where('wali_kelas_id', $userId)->get()->getRowArray();
        if (! $kelas) {
            return "<div style='padding:2rem;text-align:center;color:var(--color-error);font-weight:500;'>Anda belum terdaftar sebagai wali kelas.</div>";
        }

        $today = date('Y-m-d');
        $scanList = $db->query(
            "SELECT p.*, s.nama, s.nis, s.jenis_kelamin, k.nama as nama_kelas
             FROM presensi p
             JOIN siswa s ON p.siswa_id = s.id
             JOIN kelas k ON s.kelas_id = k.id
             WHERE p.tanggal = ? AND s.kelas_id = ?
             ORDER BY p.created_at DESC",
            [$today, $kelas['id']]
        )->getResultArray();

        return view('guru/presensi_qr', [
            'title'     => 'Scan QR - Sikha',
            'pageTitle' => 'Scan QR',
            'kelas'     => $kelas,
            'scanList'  => $scanList,
            'totalScan' => count($scanList),
        ]);
    }
}