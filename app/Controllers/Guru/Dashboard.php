<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $userId = (string) session()->get('user_id');

        $kelas     = $db->table('kelas')->select('id, nama')->where('wali_kelas_id', $userId)->get()->getRowArray();
        $kelasId   = $kelas['id'] ?? null;
        $kelasNama = $kelas['nama'] ?? '-';

        $totalSiswaWali       = 0;
        $totalPresensiHariIni = 0;
        $hariIni              = [];

        if (! $kelasId) {
            session()->setFlashdata('warning', 'Anda belum terdaftar sebagai wali kelas. Hubungi admin.');
        }

        if ($kelasId) {
            $totalSiswaWali = (int) $db->table('siswa')->where('kelas_id', $kelasId)->where('is_active', 1)->countAllResults();

            $totalPresensiHariIni = (int) $db->table('presensi p')
                ->join('siswa s', 'p.siswa_id = s.id')
                ->where('s.kelas_id', $kelasId)
                ->where('s.is_active', 1)
                ->where('p.tanggal', date('Y-m-d'))
                ->countAllResults();

            $hariIni = $db->table('presensi p')
                ->select('p.*, s.nama')
                ->join('siswa s', 'p.siswa_id = s.id')
                ->where('s.kelas_id', $kelasId)
                ->where('s.is_active', 1)
                ->where('p.tanggal', date('Y-m-d'))
                ->orderBy('p.created_at', 'DESC')
                ->limit(10)
                ->get()->getResultArray();
        }

        return view('guru/dashboard', [
            'title'                => 'Dashboard Guru - Sikha',
            'pageTitle'            => 'Dashboard',
            'kelasId'              => $kelasId,
            'kelasNama'            => $kelasNama,
            'totalSiswaWali'       => $totalSiswaWali,
            'totalPresensiHariIni' => $totalPresensiHariIni,
            'hariIni'              => $hariIni,
        ]);
    }
}
