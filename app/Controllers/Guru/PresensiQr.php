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
            return "<div style='padding:2rem;text-align:center;color:var(--color-error);font-weight:500;'>Anda belum terdaftar sebagai wali kelas.</div>";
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
