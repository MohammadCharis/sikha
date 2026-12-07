<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Models\SiswaModel;

class Qr extends BaseController
{
    public function index()
    {
        $nis   = get_str('nis', 50);
        $siswa = null;
        $error = '';

        if ($nis !== '') {
            $siswa = (new SiswaModel())->findActiveByNis($nis);
            if (! $siswa) {
                $error = 'Siswa dengan NIS tersebut tidak ditemukan.';
            }
        }

        return view('siswa/qr', [
            'title' => 'QR Code Siswa - Sikha',
            'siswa' => $siswa,
            'error' => $error,
            'nis'   => $nis,
        ]);
    }
}
