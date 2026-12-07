<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Libraries\LaporanExport;
use App\Models\KelasModel;
use App\Models\PresensiModel;

class Laporan extends BaseController
{
    public function index()
    {
        $userId = (string) session()->get('user_id');
        $kelas  = (new KelasModel())->findByWali($userId);
        if (! $kelas) {
            session()->setFlashdata('error', 'Anda belum terdaftar sebagai wali kelas.');

            return redirect()->to(site_url('guru/dashboard'));
        }

        [$bulan, $tahun, $startDate, $endDate] = report_period(get_str('bulan', 2), get_str('tahun', 4));
        $tanggalMulai                          = get_str('tanggal_mulai', 10);
        $tanggalSelesai                        = get_str('tanggal_selesai', 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            $startDate = $tanggalMulai;
            $endDate   = $tanggalSelesai;
        }

        $export = get_str('export', 20);
        $rows   = (new PresensiModel())->reportRowsForKelas($kelas['id'], $startDate, $endDate);

        if (in_array($export, ['excel', 'word', 'pdf'], true)) {
            $periode    = date('d/m/Y', strtotime($startDate)) . ' - ' . date('d/m/Y', strtotime($endDate));
            $kelasLabel = $kelas['nama'];

            return LaporanExport::respond($this->response, $export, $rows, 'nama_siswa', $periode, $kelasLabel, $bulan . '_' . $tahun);
        }

        return view('guru/laporan', [
            'title'           => 'Laporan Guru - Sikha',
            'pageTitle'       => 'Laporan',
            'kelas'           => $kelas,
            'presensiList'    => $rows,
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'tanggal_mulai'   => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);
    }
}
