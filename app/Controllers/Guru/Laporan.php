<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class Laporan extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
$stmt = $pdo->prepare("SELECT id, nama FROM kelas WHERE wali_kelas_id = ? LIMIT 1");

$stmt->execute([session()->get('user_id')]);

$kelas = $stmt->fetch();



if (! $kelas) {
    session()->setFlashdata('error', 'Anda belum terdaftar sebagai wali kelas.');
    return redirect()->to(site_url('guru/dashboard'));
}

[$bulan, $tahun, $startDate, $endDate] = report_period(get_str('bulan', 2), get_str('tahun', 4));

$tanggal_mulai = get_str('tanggal_mulai', 10);
$tanggal_selesai = get_str('tanggal_selesai', 10);
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) {
    $startDate = $tanggal_mulai;
    $endDate = $tanggal_selesai;
}

$export = get_str('export', 20);
if ($export === 'excel') {
    $body = "\xEF\xBB\xBF<meta charset='UTF-8'><table border='1'><tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr>";
    $stmt = $pdo->prepare("SELECT p.*, s.nama as nama_siswa, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE s.kelas_id = ? AND p.tanggal BETWEEN ? AND ? ORDER BY p.tanggal DESC, s.nama ASC");
    $stmt->execute([$kelas['id'], $startDate, $endDate]);
    while ($r = $stmt->fetch()) {
        $body .= '<tr><td>'.$v=excel_cell($r['tanggal']).'</td><td>'.$v=excel_cell($r['nis']).'</td><td>'.$v=excel_cell($r['nama_siswa']).'</td><td>'.$v=excel_cell($r['nama_kelas']).'</td><td>'.$v=excel_cell($r['status']).'</td><td>'.$v=excel_cell($r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '').'</td><td>'.$v=excel_cell($r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '').'</td><td>'.$v=excel_cell($r['keterangan'] ?? '').'</td></tr>';
    }
    $body .= "</table>";
    return $this->response->setHeader('Content-Type','application/vnd.ms-excel; charset=UTF-8')->setHeader('Content-Disposition','attachment; filename="laporan_presensi_'.$bulan.'_'.$tahun.'.xls"')->setBody($body);
}
$presensiList = $pdo->prepare("

    SELECT p.*, s.nama as nama_siswa, s.nis

    FROM presensi p

    JOIN siswa s ON p.siswa_id = s.id

    WHERE s.kelas_id = ? AND p.tanggal BETWEEN ? AND ?

    ORDER BY p.tanggal DESC, s.nama ASC

");

$presensiList->execute([$kelas['id'], $startDate, $endDate]);

$presensiList = $presensiList->fetchAll();




        return view('guru/laporan', [
            'title' => 'Laporan Guru - Sikha',
            'pageTitle' => 'Laporan',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


