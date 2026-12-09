<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\JamPresensiModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $userId = (string) session()->get('user_id');
        $today  = date('Y-m-d');

        $kelas     = $db->table('kelas')->select('id, nama')->where('wali_kelas_id', $userId)->get()->getRowArray();
        $kelasId   = $kelas['id'] ?? null;
        $kelasNama = $kelas['nama'] ?? '-';

        $totalSiswaWali    = 0;
        $sudahPresensi     = 0;
        $belumPresensi     = 0;
        $hariIni           = [];
        $belumPresensiList = [];
        $statusCounts      = [
            'HADIR'     => 0,
            'TERLAMBAT' => 0,
            'IZIN'      => 0,
            'SAKIT'     => 0,
            'ALFA'      => 0,
        ];

        if (! $kelasId) {
            session()->setFlashdata('warning', 'Anda belum terdaftar sebagai wali kelas. Hubungi admin.');
        }

        if ($kelasId) {
            $totalSiswaWali = (int) $db->table('siswa')
                ->where('kelas_id', $kelasId)
                ->where('is_active', 1)
                ->countAllResults();

            $rows = $db->table('presensi p')
                ->select('p.status, COUNT(*) as total')
                ->join('siswa s', 'p.siswa_id = s.id')
                ->where('s.kelas_id', $kelasId)
                ->where('s.is_active', 1)
                ->where('p.tanggal', $today)
                ->groupBy('p.status')
                ->get()->getResultArray();

            foreach ($rows as $row) {
                $status = (string) ($row['status'] ?? '');
                if (array_key_exists($status, $statusCounts)) {
                    $statusCounts[$status] = (int) $row['total'];
                }
            }

            $sudahPresensi = array_sum($statusCounts);
            $belumPresensi = max(0, $totalSiswaWali - $sudahPresensi);

            $hariIni = $db->table('presensi p')
                ->select('p.*, s.nama, s.nis')
                ->join('siswa s', 'p.siswa_id = s.id')
                ->where('s.kelas_id', $kelasId)
                ->where('s.is_active', 1)
                ->where('p.tanggal', $today)
                ->orderBy('p.created_at', 'DESC')
                ->get()->getResultArray();

            $belumPresensiList = $db->table('siswa s')
                ->select('s.id, s.nama, s.nis')
                ->join('presensi p', 'p.siswa_id = s.id AND p.tanggal = ' . $db->escape($today), 'left')
                ->where('s.kelas_id', $kelasId)
                ->where('s.is_active', 1)
                ->where('p.id', null)
                ->orderBy('s.nama', 'ASC')
                ->get()->getResultArray();
        }

        $jamPresensi = (new JamPresensiModel())->active();

        return view('guru/dashboard', [
            'title'                => 'Dashboard Guru - Sikha',
            'pageTitle'            => 'Dashboard',
            'kelasId'              => $kelasId,
            'kelasNama'            => $kelasNama,
            'totalSiswaWali'       => $totalSiswaWali,
            'totalPresensiHariIni' => $sudahPresensi,
            'sudahPresensi'        => $sudahPresensi,
            'belumPresensi'        => $belumPresensi,
            'statusCounts'         => $statusCounts,
            'hariIni'              => $hariIni,
            'belumPresensiList'    => $belumPresensiList,
            'jamPresensi'          => $jamPresensi,
            'today'                => $today,
        ]);
    }
}
