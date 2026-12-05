<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class Laporan extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $userId = (string) session()->get('user_id');
        $kelas = $db->table('kelas')->select('id, nama')->where('wali_kelas_id', $userId)->get()->getRowArray();
        if (! $kelas) {
            session()->setFlashdata('error', 'Anda belum terdaftar sebagai wali kelas.');
            return redirect()->to(site_url('guru/dashboard'));
        }

        [$bulan, $tahun, $startDate, $endDate] = report_period(get_str('bulan', 2), get_str('tahun', 4));
        $tanggalMulai = get_str('tanggal_mulai', 10);
        $tanggalSelesai = get_str('tanggal_selesai', 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            $startDate = $tanggalMulai;
            $endDate = $tanggalSelesai;
        }

        $export = get_str('export', 20);
        $params = [$kelas['id'], $startDate, $endDate];
        $sql = "SELECT p.*, s.nama as nama_siswa, s.nis, k.nama as nama_kelas
                FROM presensi p
                JOIN siswa s ON p.siswa_id = s.id
                JOIN kelas k ON s.kelas_id = k.id
                WHERE s.kelas_id = ? AND p.tanggal BETWEEN ? AND ?
                ORDER BY p.tanggal DESC, s.nama ASC";

        if ($export === 'excel') {
            $body = "\xEF\xBB\xBF<meta charset='UTF-8'><table border='1'><tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr>";
            foreach ($db->query($sql, $params)->getResultArray() as $r) {
                $body .= '<tr><td>'.excel_cell($r['tanggal']).'</td><td>'.excel_cell($r['nis']).'</td><td>'.excel_cell($r['nama_siswa']).'</td><td>'.excel_cell($r['nama_kelas']).'</td><td>'.excel_cell($r['status']).'</td><td>'.excel_cell($r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '').'</td><td>'.excel_cell($r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '').'</td><td>'.excel_cell($r['keterangan'] ?? '').'</td></tr>';
            }
            $body .= '</table>';
            return $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="laporan_presensi_' . $bulan . '_' . $tahun . '.xls"')
                ->setBody($body);
        }

        $presensiList = $db->query($sql, $params)->getResultArray();

        return view('guru/laporan', [
            'title'         => 'Laporan Guru - Sikha',
            'pageTitle'     => 'Laporan',
            'kelas'         => $kelas,
            'presensiList'  => $presensiList,
            'bulan'         => $bulan,
            'tahun'         => $tahun,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);
    }
}