<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class PresensiManual extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $request = $this->request;
        $session = session();
        $userId = (string) $session->get('user_id');

        $allKelas = $db->table('kelas')->select('id, nama')->where('wali_kelas_id', $userId)->orderBy('nama', 'ASC')->get()->getResultArray();
        $waliKelas = $allKelas[0] ?? null;
        $waliKelasId = $waliKelas['id'] ?? null;
        $waliKelasNama = $waliKelas['nama'] ?? null;

        $selectedKelasId = get_str('kelas_id', 36) ?: ($waliKelasId ?? ($allKelas[0]['id'] ?? ''));
        $kelas = null;
        foreach ($allKelas as $k) {
            if ($k['id'] === $selectedKelasId) { $kelas = $k; break; }
        }
        if (! $kelas) {
            $session->setFlashdata('error', 'Tidak ada kelas tersedia.');
            return redirect()->to(site_url('guru/dashboard'));
        }

        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('presensi_data') !== null) {
            $rawPresensi = (string) ($request->getPost('presensi_data') ?? '');
            $presensiData = json_decode($rawPresensi, true);

            $tahunAjaran = $db->table('tahun_ajaran')->select('id')->where('is_active', 1)->get()->getRowArray();
            $tahunAjaranId = $tahunAjaran['id'] ?? null;
            if (! $tahunAjaranId) { $session->setFlashdata('error', 'Tahun ajaran aktif belum diatur.'); return redirect()->back(); }

            $allowedStatuses = ['HADIR', 'TERLAMBAT', 'IZIN', 'SAKIT', 'ALFA'];
            $db->transStart();
            try {
                if (is_array($presensiData)) {
                    foreach ($presensiData as $item) {
                        if (! is_array($item)) continue;
                        $siswaId = $item['siswa_id'] ?? null;
                        $status = $item['status'] ?? 'HADIR';
                        $keterangan = is_string($item['keterangan'] ?? null) ? trim((string) $item['keterangan']) : '';
                        $keterangan = function_exists('mb_substr') ? mb_substr($keterangan, 0, 500) : substr($keterangan, 0, 500);

                        if (! is_string($siswaId) || ! in_array($status, $allowedStatuses, true)) continue;
                        $allowed = $db->table('siswa')->select('id')->where('id', $siswaId)->where('kelas_id', $kelas['id'])->where('is_active', 1)->get()->getRowArray();
                        if (! $allowed) continue;

                        $existing = $db->table('presensi')->select('id')->where('siswa_id', $siswaId)->where('tanggal', $today)->get()->getRowArray();
                        if ($existing) {
                            $db->table('presensi')->where('id', $existing['id'])->update(['status' => $status, 'keterangan' => $keterangan ?: null, 'metode' => 'manual']);
                        } else {
                            $db->query(
                                "INSERT INTO presensi (id, siswa_id, kelas_id, tahun_ajaran_id, tanggal, status, keterangan, jam_datang, metode) VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, 'manual')",
                                [$siswaId, $kelas['id'], $tahunAjaranId, $today, $status, $keterangan ?: null, $nowTime]
                            );
                        }
                    }
                }

                $db->query(
                    "INSERT IGNORE INTO presensi (id, siswa_id, kelas_id, tahun_ajaran_id, tanggal, status, metode, jam_datang)
                     SELECT UUID(), s.id, s.kelas_id, ?, ?, 'HADIR', 'manual', ?
                     FROM siswa s
                     LEFT JOIN presensi p ON s.id = p.siswa_id AND p.tanggal = ?
                     WHERE s.kelas_id = ? AND s.is_active = 1 AND p.id IS NULL",
                    [$tahunAjaranId, $today, $nowTime, $today, $kelas['id']]
                );
                log_audit('PRESENSI_MANUAL', 'Menyimpan presensi manual', ['kelas_id' => $kelas['id'], 'tanggal' => $today]);
                $db->transComplete();
            } catch (\Throwable $e) {
                $db->transRollback();
                log_message('error', 'Gagal menyimpan presensi manual: {msg}', ['msg' => $e->getMessage()]);
                $session->setFlashdata('error', 'Presensi gagal disimpan. Silakan coba lagi.');
                return redirect()->back();
            }

            return redirect()->to(site_url('guru/presensi-manual?kelas_id=' . rawurlencode($kelas['id'])));
        }

        $siswaList = $db->query(
            "SELECT s.id, s.nama, s.nis, p.status, p.keterangan
             FROM siswa s
             LEFT JOIN presensi p ON s.id = p.siswa_id AND p.tanggal = ?
             WHERE s.kelas_id = ? AND s.is_active = 1
             ORDER BY s.nama",
            [$today, $kelas['id']]
        )->getResultArray();

        return view('guru/presensi_manual', [
            'title'          => 'Presensi Manual - Sikha',
            'pageTitle'      => 'Presensi Manual',
            'allKelas'       => $allKelas,
            'kelas'          => $kelas,
            'waliKelasId'    => $waliKelasId,
            'waliKelasNama'  => $waliKelasNama,
            'selectedKelasId'=> $selectedKelasId,
            'siswaList'      => $siswaList,
            'totalSiswa'     => count($siswaList),
            'today'          => $today,
        ]);
    }
}