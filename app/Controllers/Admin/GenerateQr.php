<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class GenerateQr extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
$kelasList = $pdo->query("SELECT * FROM kelas ORDER BY nama")->fetchAll();

$siswaList = [];
$selectedKelas = get_str('kelas_id', 36);

if ($selectedKelas) {
    $stmt = $pdo->prepare("SELECT s.*, k.nama as nama_kelas FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE s.kelas_id = ? AND s.is_active = 1 ORDER BY s.nama");
    $stmt->execute([$selectedKelas]);
    $siswaList = $stmt->fetchAll();
}


        return view('admin/generate_qr', [
            'title' => 'Generate QR - Sikha',
            'pageTitle' => 'Kartu QR',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


