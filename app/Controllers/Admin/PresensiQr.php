<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PresensiModel;

class PresensiQr extends BaseController
{
    public function index()
    {
        $scanList = (new PresensiModel())->listForDate(date('Y-m-d'));

        return view('admin/presensi_qr', [
            'title'     => 'Scan QR - Sikha',
            'pageTitle' => 'Scan QR',
            'scanList'  => $scanList,
            'totalScan' => count($scanList),
        ]);
    }
}
