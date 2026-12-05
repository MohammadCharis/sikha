<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;

class Qr extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;

        $siswa = null;
        $error = '';

        $nis = get_str('nis', 50);
        if ($nis !== '') {
            $stmt = $pdo->prepare("SELECT s.*, k.nama as nama_kelas FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE s.nis = ? AND s.is_active = 1 LIMIT 1");
            $stmt->execute([$nis]);
            $siswa = $stmt->fetch();

            if (!$siswa) {
                $error = 'Siswa dengan NIS tersebut tidak ditemukan.';
            }
        }

        return view('siswa/qr', [
            'title' => 'QR Code Siswa - Sikha',
            'siswa' => $siswa,
            'error' => $error,
            'nis' => $nis,
        ]);
    }
}