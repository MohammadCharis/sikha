<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;

class Qr extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $nis = get_str('nis', 50);
        $siswa = null;
        $error = '';

        if ($nis !== '') {
            $siswa = $db->table('siswa s')
                ->select('s.*, k.nama as nama_kelas')
                ->join('kelas k', 's.kelas_id = k.id')
                ->where('s.nis', $nis)
                ->where('s.is_active', 1)
                ->limit(1)
                ->get()->getRowArray();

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