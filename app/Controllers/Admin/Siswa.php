<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Siswa extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $request = $this->request;
        $session = session();

        $siswaListRedirect = function () use ($request) {
            $search = post_str('filter_search', 100);
            $kelasId = post_str('filter_kelas_id', 36);
            $page = max(1, (int) ($request->getPost('filter_page') ?? 1));
            $params = [];
            if ($search !== '') $params['search'] = $search;
            if ($kelasId !== '') $params['kelas_id'] = $kelasId;
            if ($page > 1) $params['page'] = (string) $page;
            return redirect()->to(site_url('admin/siswa') . ($params ? '?' . http_build_query($params) : ''));
        };

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if (in_array($action, ['add', 'edit'], true)) {
                $nis = post_str('nis', 50);
                $nama = post_str('nama', 150);
                $jk = post_str('jenis_kelamin', 20);
                $kelasId = post_str('kelas_id', 36);
                $tempatLahir = post_str('tempat_lahir', 100);
                $tanggalLahir = post_str('tanggal_lahir', 10);
                $alamat = post_str('alamat', 255);
                $isActive = $request->getPost('is_active') !== null ? 1 : 0;
                $id = post_str('id', 36);

                if ($nama === '') { $session->setFlashdata('error', 'Nama lengkap siswa tidak boleh kosong.'); return redirect()->back(); }
                if (preg_match('/[0-9]/', $nama)) { $session->setFlashdata('error', 'Nama siswa tidak boleh mengandung angka.'); return redirect()->back(); }
                if (! preg_match("/^[a-zA-Z\\s\\.\\'\\-]+$/", $nama)) { $session->setFlashdata('error', 'Nama siswa tidak boleh mengandung karakter khusus.'); return redirect()->back(); }

                if ($nis === '') { $session->setFlashdata('error', 'NIS tidak boleh kosong.'); return redirect()->back(); }
                if (! ctype_digit($nis)) { $session->setFlashdata('error', 'NIS harus berupa angka.'); return redirect()->back(); }
                if (str_contains($nis, ' ')) { $session->setFlashdata('error', 'NIS tidak boleh menggunakan spasi.'); return redirect()->back(); }

                if ($jk === '' || ! in_array($jk, ['LAKI_LAKI', 'PEREMPUAN'], true)) { $session->setFlashdata('error', 'Jenis kelamin wajib dipilih.'); return redirect()->back(); }
                if ($kelasId === '') { $session->setFlashdata('error', 'Kelas wajib dipilih.'); return redirect()->back(); }

                $dup = $db->table('siswa')->select('id')->where('nis', $nis);
                if ($id !== '') {
                    $dup->where('id !=', $id);
                }
                if ($dup->get()->getRowArray()) { $session->setFlashdata('error', 'NIS sudah digunakan.'); return redirect()->back(); }

                if ($tanggalLahir && ! is_valid_date($tanggalLahir)) { $session->setFlashdata('error', 'Tanggal lahir tidak valid.'); return redirect()->back(); }

                $kelasCheck = $db->table('kelas')->select('id')->where('id', $kelasId)->get()->getRowArray();
                if (! $kelasCheck) { $session->setFlashdata('error', 'Kelas tidak ditemukan.'); return redirect()->back(); }

                if ($action === 'add') {
                    $db->query(
                        "INSERT INTO siswa (id, nis, nama, jenis_kelamin, kelas_id, tempat_lahir, tanggal_lahir, alamat, qr_code, is_active)
                         VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$nis, $nama, $jk, $kelasId, $tempatLahir ?: null, $tanggalLahir ?: null, $alamat ?: null, bin2hex(random_bytes(20)), $isActive]
                    );
                    log_audit('CREATE_SISWA', "Menambah siswa $nama");
                    $session->setFlashdata('success', "Siswa $nama berhasil ditambahkan.");
                } else {
                    if ($id === '') { $session->setFlashdata('error', 'Siswa tidak ditemukan.'); return redirect()->back(); }
                    $db->table('siswa')->where('id', $id)->update([
                        'nis'           => $nis,
                        'nama'          => $nama,
                        'jenis_kelamin' => $jk,
                        'kelas_id'      => $kelasId,
                        'tempat_lahir'  => $tempatLahir ?: null,
                        'tanggal_lahir' => $tanggalLahir ?: null,
                        'alamat'        => $alamat ?: null,
                        'is_active'     => $isActive,
                    ]);
                    log_audit('UPDATE_SISWA', "Mengubah siswa $nama");
                    $session->setFlashdata('success', "Siswa $nama berhasil diperbarui.");
                }

                return $siswaListRedirect();
            }

            if ($action === 'delete') {
                $id = post_str('id', 36);
                $siswa = $db->table('siswa')->select('id, nama')->where('id', $id)->get()->getRowArray();
                if (! $siswa) { $session->setFlashdata('error', 'Siswa tidak ditemukan.'); return redirect()->back(); }

                $presensi = $db->table('presensi')->select('id')->where('siswa_id', $id)->limit(1)->get()->getRowArray();
                if ($presensi) { $session->setFlashdata('error', 'Siswa tidak dapat dihapus karena memiliki riwayat presensi. Nonaktifkan siswa dari form edit jika diperlukan.'); return redirect()->back(); }

                $db->table('siswa')->where('id', $id)->delete();
                log_audit('DELETE_SISWA', "Menghapus siswa {$siswa['nama']}");
                $session->setFlashdata('success', "Siswa {$siswa['nama']} berhasil dihapus.");
                return $siswaListRedirect();
            }

            if ($action === 'reset_qr') {
                $id = post_str('id', 36);
                $db->table('siswa')->where('id', $id)->update(['qr_code' => bin2hex(random_bytes(20))]);
                log_audit('RESET_QR_SISWA', "Reset QR siswa $id");
                $session->setFlashdata('success', 'QR siswa berhasil direset.');
                return $siswaListRedirect();
            }
        }

        $filterKelas = get_str('kelas_id', 36);
        $search = get_str('search', 100);
        $page = max(1, (int) ($request->getGet('page') ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if ($filterKelas) { $where[] = 's.kelas_id = ?'; $params[] = $filterKelas; }
        if ($search !== '') { $where[] = '(s.nama LIKE ? OR s.nis LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $totalSiswa = (int) $db->query("SELECT COUNT(*) as total FROM siswa s $whereClause", $params)->getRowArray()['total'];
        $totalPages = max(1, (int) ceil($totalSiswa / $perPage));
        if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

        $siswaList = $db->query(
            "SELECT s.*, k.nama as nama_kelas FROM siswa s JOIN kelas k ON s.kelas_id = k.id $whereClause ORDER BY k.nama, s.nama LIMIT $perPage OFFSET $offset",
            $params
        )->getResultArray();
        $kelasList = $db->table('kelas')->select('id, nama as nama_kelas')->orderBy('nama', 'ASC')->get()->getResultArray();

        $queryBase = array_filter(['search' => $search, 'kelas_id' => $filterKelas], static fn($v) => $v !== '');
        $pageBase = site_url('admin/siswa') . '?' . ($queryBase ? http_build_query($queryBase) . '&' : '') . 'page=';
        $firstRow = $totalSiswa === 0 ? 0 : $offset + 1;
        $lastRow = min($offset + count($siswaList), $totalSiswa);

        return view('admin/siswa', [
            'title'       => 'Data Siswa - Sikha',
            'pageTitle'   => 'Data Siswa',
            'siswaList'   => $siswaList,
            'kelasList'   => $kelasList,
            'filterKelas' => $filterKelas,
            'search'      => $search,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'totalSiswa'  => $totalSiswa,
            'pageBase'    => $pageBase,
            'firstRow'    => $firstRow,
            'lastRow'     => $lastRow,
            'offset'      => $offset,
        ]);
    }
}