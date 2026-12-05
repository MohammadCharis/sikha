<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Laporan extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();

$kelas_id = get_str('kelas_id', 36);


[$bulan, $tahun, $startDate, $endDate] = report_period(get_str('bulan', 2), get_str('tahun', 4));


$tanggal_mulai = get_str('tanggal_mulai', 10);


$tanggal_selesai = get_str('tanggal_selesai', 10);


if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) {


    $startDate = $tanggal_mulai;


    $endDate = $tanggal_selesai;


}


$status = get_str('status', 20);


$export = get_str('export', 20);


if (!in_array($status, ['', 'HADIR', 'TERLAMBAT', 'IZIN', 'SAKIT', 'ALFA'], true)) $status = '';





$where = ["p.tanggal BETWEEN ? AND ?"];


$params = [$startDate, $endDate];


if ($kelas_id) { $where[] = "s.kelas_id = ?"; $params[] = $kelas_id; }


if ($status) { $where[] = "p.status = ?"; $params[] = $status; }


$whereClause = implode(" AND ", $where);





if ($export === 'excel') {
    $body = "\xEF\xBB\xBF<meta charset='UTF-8'><table border='1'><tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr>";
    $stmt = $pdo->prepare("SELECT p.*, s.nama, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE $whereClause ORDER BY p.tanggal DESC, s.nama");
    $stmt->execute($params);
    while ($r = $stmt->fetch()) {
        $body .= '<tr><td>'.$v=excel_cell($r['tanggal']).'</td><td>'.$v=excel_cell($r['nis']).'</td><td>'.$v=excel_cell($r['nama']).'</td><td>'.$v=excel_cell($r['nama_kelas']).'</td><td>'.$v=excel_cell($r['status']).'</td><td>'.$v=excel_cell($r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '').'</td><td>'.$v=excel_cell($r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '').'</td><td>'.$v=excel_cell($r['keterangan'] ?? '').'</td></tr>';
    }
    $body .= "</table>";
    return $this->response->setHeader('Content-Type','application/vnd.ms-excel; charset=UTF-8')->setHeader('Content-Disposition','attachment; filename="laporan_presensi_'.$bulan.'_'.$tahun.'.xls"')->setBody($body);
}
$kelasList = $pdo->query("SELECT id, nama as nama_kelas FROM kelas ORDER BY nama")->fetchAll();


$stmt = $pdo->prepare("SELECT p.*, s.nama, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE $whereClause ORDER BY p.tanggal DESC, s.nama LIMIT 500");


$stmt->execute($params);


$presensiList = $stmt->fetchAll();



        return view('admin/laporan', [
            'title' => 'Laporan - Sikha',
            'pageTitle' => 'Laporan',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


