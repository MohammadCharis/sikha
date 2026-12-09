<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PresensiModel;
use App\Models\TahunAjaranModel;
use Throwable;

class PresensiManual extends BaseController
{
    public function index()
    {
        $request       = $this->request;
        $session       = session();
        $userId        = (string) $session->get('user_id');
        $kelasModel    = new KelasModel();
        $presensiModel = new PresensiModel();

        $allKelas      = $kelasModel->where('wali_kelas_id', $userId)->orderBy('nama', 'ASC')->findAll();
        $waliKelas     = $allKelas[0] ?? null;
        $waliKelasId   = $waliKelas['id'] ?? null;
        $waliKelasNama = $waliKelas['nama'] ?? null;

        $selectedKelasId = get_str('kelas_id', 36) ?: ($waliKelasId ?? ($allKelas[0]['id'] ?? ''));
        $tampilkanDropdown = count($allKelas) > 1;
        $kelas           = null;

        foreach ($allKelas as $k) {
            if ($k['id'] === $selectedKelasId) {
                $kelas = $k;
                break;
            }
        }
        if (! $kelas) {
            if (! $waliKelas) {
                $session->setFlashdata('error', 'Anda belum terdaftar sebagai wali kelas.');
            } else {
                $session->setFlashdata('error', 'Kelas tidak ditemukan.');
            }

            return redirect()->to(site_url('guru/dashboard'));
        }

        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('presensi_data') !== null) {
            $presensiData  = json_decode((string) ($request->getPost('presensi_data') ?? ''), true);
            $tahunAjaran   = (new TahunAjaranModel())->active();
            $tahunAjaranId = $tahunAjaran['id'] ?? null;
            if (! $tahunAjaranId) {
                $session->setFlashdata('error', 'Tahun ajaran aktif belum diatur.');

                return redirect()->back();
            }

            $allowedStatuses = ['HADIR', 'TERLAMBAT', 'IZIN', 'SAKIT', 'ALFA'];
            $db = db_connect();

            try {
                $db->transException(true)->transStart();
                if (is_array($presensiData)) {
                    foreach ($presensiData as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $siswaId    = $item['siswa_id'] ?? null;
                        $status     = $item['status'] ?? 'HADIR';
                        $keterangan = is_string($item['keterangan'] ?? null) ? trim((string) $item['keterangan']) : '';
                        $keterangan = function_exists('mb_substr') ? mb_substr($keterangan, 0, 500) : substr($keterangan, 0, 500);
                        if (! is_string($siswaId) || ! in_array($status, $allowedStatuses, true)) {
                            continue;
                        }

                        $allowed = $db->table('siswa')->select('id')->where(['id' => $siswaId, 'kelas_id' => $kelas['id'], 'is_active' => 1])->get()->getRowArray();
                        if (! $allowed) {
                            continue;
                        }

                        $existing  = $presensiModel->findBySiswaTanggal($siswaId, $today);
                        $isPresent = in_array($status, ['HADIR', 'TERLAMBAT'], true);
                        $jamDatang = $isPresent ? (($existing['jam_datang'] ?? null) ?: $nowTime) : null;
                        $jamPulang = $isPresent ? ($existing['jam_pulang'] ?? null) : null;
                        if ($existing) {
                            $presensiModel->update($existing['id'], [
                                'status'     => $status,
                                'keterangan' => $keterangan ?: null,
                                'metode'     => 'manual',
                                'jam_datang' => $jamDatang,
                                'jam_pulang' => $jamPulang,
                            ]);
                        } else {
                            $presensiModel->insert([
                                'siswa_id'        => $siswaId,
                                'kelas_id'        => $kelas['id'],
                                'tahun_ajaran_id' => $tahunAjaranId,
                                'tanggal'         => $today,
                                'status'          => $status,
                                'keterangan'      => $keterangan ?: null,
                                'jam_datang'      => $jamDatang,
                                'jam_pulang'      => $jamPulang,
                                'metode'          => 'manual',
                            ]);
                        }
                    }
                }

                log_audit('PRESENSI_MANUAL', 'Menyimpan presensi manual', ['kelas_id' => $kelas['id'], 'tanggal' => $today]);
                $db->transComplete();
                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Transaksi presensi manual gagal.');
                }
            } catch (Throwable $e) {
                log_message('error', 'Gagal menyimpan presensi manual: {msg}', ['msg' => $e->getMessage()]);
                $session->setFlashdata('error', 'Presensi gagal disimpan. Silakan coba lagi.');

                return redirect()->back();
            }

            return redirect()->to(site_url('guru/presensi-manual?kelas_id=' . rawurlencode($kelas['id'])));
        }

        $siswaList = db_connect()->query(
            'SELECT s.id, s.nama, s.nis, p.status, p.keterangan
             FROM siswa s
             LEFT JOIN presensi p ON s.id = p.siswa_id AND p.tanggal = ?
             WHERE s.kelas_id = ? AND s.is_active = 1
             ORDER BY s.nama',
            [$today, $kelas['id']],
        )->getResultArray();

        return view('guru/presensi_manual', [
            'title'           => 'Presensi Manual - Sikha',
            'pageTitle'       => 'Presensi Manual',
            'allKelas'        => $allKelas,
            'kelas'           => $kelas,
            'waliKelasId'     => $waliKelasId,
            'waliKelasNama'   => $waliKelasNama,
            'selectedKelasId' => $selectedKelasId,
            'tampilkanDropdown' => $tampilkanDropdown,
            'siswaList'       => $siswaList,
            'totalSiswa'      => count($siswaList),
            'today'           => $today,
        ]);
    }
}
