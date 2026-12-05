<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
$stmt = $pdo->prepare("SELECT id FROM kelas WHERE wali_kelas_id = ? LIMIT 1");
$stmt->execute([session()->get('user_id')]);
$kelas = $stmt->fetch();
$kelasId = $kelas ? $kelas['id'] : null;

$totalSiswaWali = 0;
$totalPresensiHariIni = 0;
$kelasNama = '-';
        $hariIni = [];

if ($kelasId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM siswa WHERE kelas_id = ? AND is_active = 1");
    $stmt->execute([$kelasId]);
    $totalSiswaWali = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM presensi p JOIN siswa s ON p.siswa_id = s.id WHERE s.kelas_id = ? AND p.tanggal = ?");
    $stmt->execute([$kelasId, date('Y-m-d')]);
    $totalPresensiHariIni = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT p.*, s.nama FROM presensi p JOIN siswa s ON p.siswa_id = s.id WHERE s.kelas_id = ? AND p.tanggal = ? ORDER BY p.created_at DESC LIMIT 10");
    $stmt->execute([$kelasId, date('Y-m-d')]);
    $hariIni = $stmt->fetchAll();

    $st = $pdo->prepare("SELECT nama FROM kelas WHERE id = ?");
    $st->execute([$kelasId]);
    $kelasNama = $st->fetchColumn() ?: '-';
}


        return view('guru/dashboard', [
            'title' => 'Dashboard Guru - Sikha',
            'pageTitle' => 'Dashboard',
            'pdo' => $pdo,
            'hariIni' => $hariIni ?? [],
        ] + get_defined_vars());
    }
}


