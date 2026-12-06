<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PresensiModel;

class Laporan extends BaseController
{
    public function index()
    {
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

        $presensiModel = new PresensiModel();
        $rows = $presensiModel->reportRows($startDate, $endDate, $kelasId ?: null, $status);

        if ($export === 'excel') {
    $periode = date('d/m/Y', strtotime($startDate)) . ' - ' . date('d/m/Y', strtotime($endDate));
    $kelasLabel = ($kelasId && $rows) ? $rows[0]['nama_kelas'] : 'Semua Kelas';
    $xlsx = \App\Libraries\PresensiXlsx::build($rows, 'nama', 'Laporan Presensi Siswa', $periode, $kelasLabel);
    return $this->response
        ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->setHeader('Content-Disposition', 'attachment; filename="laporan_presensi_' . $bulan . '_' . $tahun . '.xlsx"')
        ->setBody($xlsx);
}

        return view('admin/laporan', [
            'title'        => 'Laporan - Sikha',
            'pageTitle'    => 'Laporan',
            'kelasList'    => (new KelasModel())->options(),
            'presensiList' => $rows,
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