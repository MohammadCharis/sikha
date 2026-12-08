<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PresensiModel;

class PresensiQr extends BaseController
{
    public function index()
    {
        $userId = (string) session()->get('user_id');
        $kelas  = (new KelasModel())->findByWali($userId);
        if (! $kelas) {
            session()->setFlashdata('error', 'Anda belum terdaftar sebagai wali kelas.');

            return redirect()->to(site_url('guru/dashboard'));
        }

        $scanList = (new PresensiModel())->listForDate(date('Y-m-d'), $kelas['id']);

        return view('guru/presensi_qr', [
            'title'     => 'Scan QR - Sikha',
            'pageTitle' => 'Scan QR',
            'kelas'     => $kelas,
            'scanList'  => $scanList,
            'totalScan' => count($scanList),
        ]);
    }
}
