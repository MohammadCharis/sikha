<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use CodeIgniter\HTTP\ResponseInterface;

class Presensi extends BaseController
{
    public function index(): ResponseInterface
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(405)->setJSON(['success' => false, 'message' => 'Metode tidak diizinkan.']);
        }

        $session = session();
        if (! $session->get('user_id')) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Sesi login telah berakhir.']);
        }

        $db = db_connect();
        $user = $db->table('users')->select('role,is_active')->where('id', $session->get('user_id'))->get()->getRowArray();
        if (! $user || (int) $user['is_active'] !== 1) {
            $session->destroy();
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Akun tidak aktif.']);
        }
        if (! in_array($user['role'], ['ADMIN', 'GURU'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Anda tidak memiliki akses.']);
        }

        $input = $this->request->getJSON(true);
        if (! is_array($input)) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Data permintaan tidak valid.']);
        }

        $qrCode = is_string($input['qr_code'] ?? null) ? trim($input['qr_code']) : '';
        if ($qrCode === '' || ! preg_match('/^(?:[a-f0-9]{20}|[a-f0-9]{40})$/i', $qrCode)) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'QR Code tidak valid.']);
        }

        $siswa = $db->query(
            'SELECT s.id, s.nama, s.nis, s.jenis_kelamin, s.kelas_id, k.nama AS nama_kelas, k.wali_kelas_id
             FROM siswa s JOIN kelas k ON s.kelas_id = k.id
             WHERE s.qr_code = ? AND s.is_active = 1 LIMIT 1',
            [$qrCode]
        )->getRowArray();

        if (! $siswa) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Siswa tidak ditemukan atau tidak aktif.']);
        }
        if ($user['role'] === 'GURU' && $siswa['wali_kelas_id'] !== $session->get('user_id')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'QR ini bukan milik siswa kelas Anda.']);
        }

        $tahunAjaran = $db->query('SELECT id FROM tahun_ajaran WHERE is_active = 1 LIMIT 1')->getRowArray();
        if (! $tahunAjaran) {
            return $this->response->setStatusCode(409)->setJSON(['success' => false, 'message' => 'Tahun ajaran aktif belum diatur.']);
        }

        $today = date('Y-m-d');
        $nowTime = date('H:i:s');
        $jamSetting = $db->query('SELECT jam_masuk, toleransi_menit FROM jam_presensi WHERE is_active = 1 LIMIT 1')->getRowArray();
        $status = 'HADIR';
        if ($jamSetting) {
            $deadline = strtotime($today . ' ' . $jamSetting['jam_masuk']) + ((int) $jamSetting['toleransi_menit'] * 60);
            if (time() > $deadline) {
                $status = 'TERLAMBAT';
            }
        }

        try {
            $db->transStart();
            $db->query(
                "INSERT INTO presensi (id, siswa_id, kelas_id, tahun_ajaran_id, tanggal, status, metode, jam_datang)
                 VALUES (UUID(), ?, ?, ?, ?, ?, 'QR', ?)",
                [$siswa['id'], $siswa['kelas_id'], $tahunAjaran['id'], $today, $status, $nowTime]
            );
            (new AuditLogModel())->log('PRESENSI_QR', 'Mencatat presensi QR', ['siswa_id' => $siswa['id'], 'status' => $status]);
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal.');
            }
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, 'Duplicate') || str_contains($msg, '1062')) {
                return $this->response->setStatusCode(409)->setJSON(['success' => false, 'message' => $siswa['nama'] . ' sudah melakukan presensi hari ini.']);
            }
            log_message('error', 'Gagal menyimpan presensi QR: {msg}', ['msg' => $msg]);
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Presensi gagal disimpan. Silakan coba lagi.']);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Presensi datang berhasil dicatat untuk ' . $siswa['nama'],
            'data'    => [
                'nama' => $siswa['nama'],
                'nis' => $siswa['nis'],
                'nama_kelas' => $siswa['nama_kelas'],
                'jenis_kelamin' => $siswa['jenis_kelamin'],
                'type' => 'DATANG',
                'status' => $status,
            ],
        ]);
    }
}