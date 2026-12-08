<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\PresensiModel;
use App\Models\SiswaModel;

class Siswa extends BaseController
{
    public function index()
    {
        $request       = $this->request;
        $session       = session();
        $siswaModel    = new SiswaModel();
        $kelasModel    = new KelasModel();
        $presensiModel = new PresensiModel();

        $siswaListRedirect = static function () use ($request) {
            $search  = post_str('filter_search', 100);
            $kelasId = post_str('filter_kelas_id', 36);
            $page    = max(1, (int) ($request->getPost('filter_page') ?? 1));
            $params  = [];
            if ($search !== '') {
                $params['search'] = $search;
            }
            if ($kelasId !== '') {
                $params['kelas_id'] = $kelasId;
            }
            if ($page > 1) {
                $params['page'] = (string) $page;
            }

            return redirect()->to(site_url('admin/siswa') . ($params ? '?' . http_build_query($params) : ''));
        };

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if (in_array($action, ['add', 'edit'], true)) {
                $nis          = post_str('nis', 50);
                $nama         = post_str('nama', 150);
                $jk           = post_str('jenis_kelamin', 20);
                $kelasId      = post_str('kelas_id', 36);
                $tempatLahir  = post_str('tempat_lahir', 100);
                $tanggalLahir = post_str('tanggal_lahir', 10);
                $alamat       = post_str('alamat', 255);
                $isActive     = $request->getPost('is_active') !== null ? 1 : 0;
                $id           = post_str('id', 36);

                if ($nama === '') {
                    $session->setFlashdata('error', 'Nama lengkap siswa tidak boleh kosong.');

                    return redirect()->back();
                }
                if (preg_match('/[0-9]/', $nama)) {
                    $session->setFlashdata('error', 'Nama siswa tidak boleh mengandung angka.');

                    return redirect()->back();
                }
                if (! preg_match("/^[\\p{L}\\p{M}\\s.,'\\-]+$/u", $nama)) {
                    $session->setFlashdata('error', 'Nama siswa mengandung karakter yang tidak diizinkan.');

                    return redirect()->back();
                }
                if ($nis === '') {
                    $session->setFlashdata('error', 'NIS tidak boleh kosong.');

                    return redirect()->back();
                }
                if (! ctype_digit($nis)) {
                    $session->setFlashdata('error', 'NIS harus berupa angka.');

                    return redirect()->back();
                }
                if (str_contains($nis, ' ')) {
                    $session->setFlashdata('error', 'NIS tidak boleh menggunakan spasi.');

                    return redirect()->back();
                }
                if ($jk === '' || ! in_array($jk, ['LAKI_LAKI', 'PEREMPUAN'], true)) {
                    $session->setFlashdata('error', 'Jenis kelamin wajib dipilih.');

                    return redirect()->back();
                }
                if ($kelasId === '') {
                    $session->setFlashdata('error', 'Kelas wajib dipilih.');

                    return redirect()->back();
                }
                if ($siswaModel->nisExists($nis, $id ?: null)) {
                    $session->setFlashdata('error', 'NIS sudah digunakan.');

                    return redirect()->back();
                }
                if ($tanggalLahir && ! is_valid_date($tanggalLahir)) {
                    $session->setFlashdata('error', 'Tanggal lahir tidak valid.');

                    return redirect()->back();
                }
                if (! $kelasModel->select('id')->find($kelasId)) {
                    $session->setFlashdata('error', 'Kelas tidak ditemukan.');

                    return redirect()->back();
                }

                $data = [
                    'nis'           => $nis,
                    'nama'          => $nama,
                    'jenis_kelamin' => $jk,
                    'kelas_id'      => $kelasId,
                    'tempat_lahir'  => $tempatLahir ?: null,
                    'tanggal_lahir' => $tanggalLahir ?: null,
                    'alamat'        => $alamat ?: null,
                    'is_active'     => $isActive,
                ];

                if ($action === 'add') {
                    $data['qr_code'] = bin2hex(random_bytes(20));
                    $insertId = $siswaModel->skipValidation(true)->insert($data);
                    if ($insertId === false) {
                        $session->setFlashdata('error', implode(' ', $siswaModel->errors()) ?: 'Gagal menambah siswa.');

                        return redirect()->back();
                    }
                    log_audit('CREATE_SISWA', "Menambah siswa {$nama}");
                    $session->setFlashdata('success', "Siswa {$nama} berhasil ditambahkan.");
                } else {
                    if ($id === '') {
                        $session->setFlashdata('error', 'Siswa tidak ditemukan.');

                        return redirect()->back();
                    }
                    $existing = $siswaModel->select('id')->find($id);
                    if (! $existing) {
                        $session->setFlashdata('error', 'Siswa tidak ditemukan.');

                        return redirect()->back();
                    }
                    $db = db_connect();
                    try {
                        $db->table('siswa')->where('id', $id)->update($data + ['updated_at' => date('Y-m-d H:i:s')]);
                    } catch (\Throwable $e) {
                        log_message('error', 'Gagal update siswa: {msg}', ['msg' => $e->getMessage()]);
                        $session->setFlashdata('error', 'Gagal memperbarui siswa. ' . $e->getMessage());

                        return redirect()->back();
                    }
                    log_audit('UPDATE_SISWA', "Mengubah siswa {$nama}");
                    $session->setFlashdata('success', "Siswa {$nama} berhasil diperbarui.");
                }

                return $siswaListRedirect();
            }

            if ($action === 'delete') {
                $id    = post_str('id', 36);
                $siswa = $siswaModel->select('id, nama')->find($id);
                if (! $siswa) {
                    $session->setFlashdata('error', 'Siswa tidak ditemukan.');

                    return redirect()->back();
                }

                $db = db_connect();
                $db->transStart();
                $db->table('presensi')->where('siswa_id', $id)->delete();
                $db->table('siswa')->where('id', $id)->delete();
                $db->transComplete();

                if ($db->transStatus() === false) {
                    $session->setFlashdata('error', 'Gagal menghapus siswa. Silakan coba lagi.');

                    return redirect()->back();
                }

                log_audit('DELETE_SISWA', "Menghapus siswa {$siswa['nama']} beserta riwayat presensi");
                $session->setFlashdata('success', "Siswa {$siswa['nama']} berhasil dihapus.");

                return $siswaListRedirect();
            }

            if ($action === 'reset_qr') {
                $id    = post_str('id', 36);
                $siswa = $siswaModel->select('id, nama')->find($id);
                if (! $siswa) {
                    $session->setFlashdata('error', 'Siswa tidak ditemukan.');

                    return redirect()->back();
                }
                try {
                    db_connect()->table('siswa')->where('id', $id)->update([
                        'qr_code'    => bin2hex(random_bytes(20)),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                    log_message('error', 'Gagal reset QR siswa: {msg}', ['msg' => $e->getMessage()]);
                    $session->setFlashdata('error', 'Gagal mereset QR siswa. ' . $e->getMessage());

                    return redirect()->back();
                }
                log_audit('RESET_QR_SISWA', "Reset QR siswa {$siswa['nama']}");
                $session->setFlashdata('success', 'QR siswa berhasil direset.');

                return $siswaListRedirect();
            }
        }

        $filterKelas = get_str('kelas_id', 36) ?: null;
        $search      = get_str('search', 100);
        $page        = max(1, (int) ($request->getGet('page') ?? 1));
        $perPage     = 20;

        $totalSiswa = $siswaModel->countForAdmin($filterKelas, $search);
        $totalPages = max(1, (int) ceil($totalSiswa / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $siswaList = $siswaModel->listForAdmin($filterKelas, $search, $perPage, $offset);
        $kelasList = $kelasModel->select('id, nama as nama_kelas')->orderBy('nama', 'ASC')->findAll();
        $queryBase = array_filter(['search' => $search, 'kelas_id' => $filterKelas ?? ''], static fn ($v) => $v !== '');

        return view('admin/siswa', [
            'title'       => 'Data Siswa - Sikha',
            'pageTitle'   => 'Data Siswa',
            'siswaList'   => $siswaList,
            'kelasList'   => $kelasList,
            'filterKelas' => $filterKelas ?? '',
            'search'      => $search,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'totalSiswa'  => $totalSiswa,
            'pageBase'    => site_url('admin/siswa') . '?' . ($queryBase ? http_build_query($queryBase) . '&' : '') . 'page=',
            'firstRow'    => $totalSiswa === 0 ? 0 : $offset + 1,
            'lastRow'     => min($offset + count($siswaList), $totalSiswa),
            'offset'      => $offset,
        ]);
    }
}
