<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class GenerateQr extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $kelasList = $db->table('kelas')->orderBy('nama', 'ASC')->get()->getResultArray();
        $selectedKelas = get_str('kelas_id', 36);
        $siswaList = [];

        if ($selectedKelas !== '') {
            $siswaList = $db->table('siswa s')
                ->select('s.*, k.nama as nama_kelas')
                ->join('kelas k', 's.kelas_id = k.id')
                ->where('s.kelas_id', $selectedKelas)
                ->where('s.is_active', 1)
                ->orderBy('s.nama', 'ASC')
                ->get()->getResultArray();
        }

        return view('admin/generate_qr', [
            'title'         => 'Generate QR - Sikha',
            'pageTitle'     => 'Kartu QR',
            'kelasList'     => $kelasList,
            'selectedKelas' => $selectedKelas,
            'siswaList'     => $siswaList,
        ]);
    }
}