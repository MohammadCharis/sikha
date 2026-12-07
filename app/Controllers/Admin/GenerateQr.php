<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\SiswaModel;

class GenerateQr extends BaseController
{
    public function index()
    {
        $kelasModel    = new KelasModel();
        $siswaModel    = new SiswaModel();
        $selectedKelas = get_str('kelas_id', 36);
        $siswaList     = $selectedKelas !== '' ? $siswaModel->listForQr($selectedKelas) : [];

        return view('admin/generate_qr', [
            'title'         => 'Generate QR - Sikha',
            'pageTitle'     => 'Kartu QR',
            'kelasList'     => $kelasModel->options(),
            'selectedKelas' => $selectedKelas,
            'siswaList'     => $siswaList,
        ]);
    }
}
