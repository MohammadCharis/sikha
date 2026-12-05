<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Laporan extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $kelasId = get_str('kelas_id', 36);
        [$bulan, $tahun, $startDate, $endDate] = report_period(get_str('bulan', 2), get_str('tahun', 4));

        $tanggalMulai = get_str('tanggal_mulai', 10);
        $tanggalSelesai = get_str('tanggal_selesai', 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            $startDate = $tanggalMulai;
            $endDate = $tanggalSelesai;
        }

        $status = get_str('status', 20);
        $export = get_str('export', 20);
        if (! in_array($status, ['', 'HADIR', 'TERLAMBAT', 'IZIN', 'SAKIT', 'ALFA'], true)) $status = '';

        $where = ['p.tanggal >= ?' => $startDate, 'p.tanggal <= ?' => $endDate];
        $params = [$startDate, $endDate];
        $sqlWhere = ['p.tanggal BETWEEN ? AND ?'];
        if ($kelasId !== '') { $sqlWhere[] = 's.kelas_id = ?'; $params[] = $kelasId; }
        if ($status !== '') { $sqlWhere[] = 'p.status = ?'; $params[] = $status; }
        $whereClause = implode(' AND ', $sqlWhere);

        if ($export === 'excel') {
            $body = "\xEF\xBB\xBF<meta charset='UTF-8'><table border='1'><tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr>";
            $rows = $db->query("SELECT p.*, s.nama, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE $whereClause ORDER BY p.tanggal DESC, s.nama", $params)->getResultArray();
            foreach ($rows as $r) {
                $body .= '<tr><td>'.excel_cell($r['tanggal']).'</td><td>'.excel_cell($r['nis']).'</td><td>'.excel_cell($r['nama']).'</td><td>'.excel_cell($r['nama_kelas']).'</td><td>'.excel_cell($r['status']).'</td><td>'.excel_cell($r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '').'</td><td>'.excel_cell($r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '').'</td><td>'.excel_cell($r['keterangan'] ?? '').'</td></tr>';
            }
            $body .= '</table>';
            return $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="laporan_presensi_' . $bulan . '_' . $tahun . '.xls"')
                ->setBody($body);
        }

        $kelasList = $db->table('kelas')->select('id, nama as nama_kelas')->orderBy('nama', 'ASC')->get()->getResultArray();
        $presensiList = $db->query(
            "SELECT p.*, s.nama, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE $whereClause ORDER BY p.tanggal DESC, s.nama LIMIT 500",
            $params
        )->getResultArray();

        return view('admin/laporan', [
            'title'        => 'Laporan - Sikha',
            'pageTitle'    => 'Laporan',
            'kelasList'    => $kelasList,
            'presensiList' => $presensiList,
            'kelas_id'     => $kelasId,
            'bulan'        => $bulan,
            'tahun'        => $tahun,
            'startDate'    => $startDate,
            'endDate'      => $endDate,
            'status'       => $status,
            'tanggal_mulai'=> $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);
    }
}