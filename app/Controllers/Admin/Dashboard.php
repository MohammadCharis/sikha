<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $today = date('Y-m-d');
        $stats = $db->query(
            "SELECT
                (SELECT COUNT(*) FROM siswa WHERE is_active = 1) AS total_siswa,
                (SELECT COUNT(*) FROM kelas) AS total_kelas,
                (SELECT COUNT(*) FROM users WHERE is_active = 1 AND role = 'GURU') AS total_guru,
                (SELECT COUNT(*) FROM presensi WHERE tanggal = ? AND status IN ('HADIR', 'TERLAMBAT')) AS presensi_hari_ini",
            [$today]
        )->getRowArray() ?? [];

        $gender = ['LAKI_LAKI' => 0, 'PEREMPUAN' => 0];
        foreach ($db->query("SELECT jenis_kelamin, COUNT(*) as count FROM siswa WHERE is_active = 1 GROUP BY jenis_kelamin")->getResultArray() as $row) {
            $gender[$row['jenis_kelamin']] = (int) $row['count'];
        }
        $totalGender = $gender['LAKI_LAKI'] + $gender['PEREMPUAN'];
        $pctLaki = $totalGender > 0 ? round($gender['LAKI_LAKI'] / $totalGender * 100) : 0;
        $pctPerempuan = $totalGender > 0 ? round($gender['PEREMPUAN'] / $totalGender * 100) : 0;

        $metode = ['scan' => 0, 'manual' => 0];
        foreach ($db->query("SELECT metode, COUNT(*) as count FROM presensi WHERE metode IS NOT NULL GROUP BY metode")->getResultArray() as $row) {
            $m = strtolower((string) $row['metode']);
            if (str_contains($m, 'scan') || str_contains($m, 'qr')) $metode['scan'] += (int) $row['count'];
            else $metode['manual'] += (int) $row['count'];
        }
        $totalMetode = $metode['scan'] + $metode['manual'];
        $pctScan = $totalMetode > 0 ? round($metode['scan'] / $totalMetode * 100) : 0;
        $pctManual = $totalMetode > 0 ? round($metode['manual'] / $totalMetode * 100) : 0;

        $trenData = [];
        $currentWeek = new \DateTimeImmutable('monday this week');
        $weekStarts = [];
        for ($i = 5; $i >= 0; $i--) $weekStarts[] = $currentWeek->modify("-$i weeks");
        $trendStart = $weekStarts[0]->format('Y-m-d');
        $trendEnd = $weekStarts[5]->modify('+6 days')->format('Y-m-d');
        $rows = $db->query(
            "SELECT YEARWEEK(tanggal, 1) AS week_key, COUNT(*) AS total, SUM(status IN ('HADIR', 'TERLAMBAT')) AS hadir
             FROM presensi WHERE tanggal BETWEEN ? AND ? GROUP BY YEARWEEK(tanggal, 1)",
            [$trendStart, $trendEnd]
        )->getResultArray();
        $trendStats = [];
        foreach ($rows as $r) $trendStats[(string) $r['week_key']] = $r;
        foreach ($weekStarts as $ws) {
            $s = $trendStats[$ws->format('oW')] ?? ['total' => 0, 'hadir' => 0];
            $pctHadir = (int) $s['total'] > 0 ? round((int) $s['hadir'] / (int) $s['total'] * 100) : 0;
            $trenData[] = ['week' => $ws->format('d/m'), 'value' => min(100, $pctHadir)];
        }

        return view('admin/dashboard', [
            'title' => 'Dashboard Admin - Sikha',
            'pageTitle' => 'Dashboard',
            'totalSiswa' => (int) ($stats['total_siswa'] ?? 0),
            'totalKelas' => (int) ($stats['total_kelas'] ?? 0),
            'totalGuru' => (int) ($stats['total_guru'] ?? 0),
            'totalPresensiHariIni' => (int) ($stats['presensi_hari_ini'] ?? 0),
            'pctLaki' => $pctLaki,
            'pctPerempuan' => $pctPerempuan,
            'pctScan' => $pctScan,
            'pctManual' => $pctManual,
            'trenData' => $trenData,
        ]);
    }
}


