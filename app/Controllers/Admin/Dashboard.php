<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PresensiModel;
use App\Models\SiswaModel;
use App\Models\UserModel;
use DateTimeImmutable;

class Dashboard extends BaseController
{
    public function index()
    {
        $today         = date('Y-m-d');
        $siswaModel    = new SiswaModel();
        $kelasModel    = new KelasModel();
        $userModel     = new UserModel();
        $presensiModel = new PresensiModel();

        $gender = ['LAKI_LAKI' => 0, 'PEREMPUAN' => 0];

        foreach ($presensiModel->genderDistribution() as $row) {
            $gender[$row['jenis_kelamin']] = (int) $row['count'];
        }
        $totalGender = $gender['LAKI_LAKI'] + $gender['PEREMPUAN'];

        $metode = ['scan' => 0, 'manual' => 0];

        foreach ($presensiModel->methodDistribution() as $row) {
            $m = strtolower((string) $row['metode']);
            if (str_contains($m, 'scan') || str_contains($m, 'qr')) {
                $metode['scan'] += (int) $row['count'];
            } else {
                $metode['manual'] += (int) $row['count'];
            }
        }
        $totalMetode = $metode['scan'] + $metode['manual'];

        $trenData    = [];
        $currentWeek = new DateTimeImmutable('monday this week');
        $weekStarts  = [];

        for ($i = 5; $i >= 0; $i--) {
            $weekStarts[] = $currentWeek->modify("-{$i} weeks");
        }
        $rows       = $presensiModel->weeklyTrend($weekStarts[0]->format('Y-m-d'), $weekStarts[5]->modify('+6 days')->format('Y-m-d'));
        $trendStats = [];

        foreach ($rows as $r) {
            $trendStats[(string) $r['week_key']] = $r;
        }

        foreach ($weekStarts as $ws) {
            $s          = $trendStats[$ws->format('oW')] ?? ['total' => 0, 'hadir' => 0];
            $pctHadir   = (int) $s['total'] > 0 ? round((int) $s['hadir'] / (int) $s['total'] * 100) : 0;
            $trenData[] = ['week' => $ws->format('d/m'), 'value' => min(100, $pctHadir)];
        }

        return view('admin/dashboard', [
            'title'                => 'Dashboard Admin - Sikha',
            'pageTitle'            => 'Dashboard',
            'totalSiswa'           => $siswaModel->countActive(),
            'totalKelas'           => $kelasModel->countAllResults(),
            'totalGuru'            => $userModel->where('role', 'GURU')->where('is_active', 1)->countAllResults(),
            'totalPresensiHariIni' => $presensiModel->countHadirTanggal($today),
            'pctLaki'              => $totalGender > 0 ? round($gender['LAKI_LAKI'] / $totalGender * 100) : 0,
            'pctPerempuan'         => $totalGender > 0 ? round($gender['PEREMPUAN'] / $totalGender * 100) : 0,
            'pctScan'              => $totalMetode > 0 ? round($metode['scan'] / $totalMetode * 100) : 0,
            'pctManual'            => $totalMetode > 0 ? round($metode['manual'] / $totalMetode * 100) : 0,
            'trenData'             => $trenData,
        ]);
    }
}
