<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Kelas extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $request = $this->request;
        $session = session();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'add' || $action === 'edit') {
                $nama = post_str('nama', 100);
                $waliKelasId = post_str('wali_kelas_id', 36) ?: null;
                $id = post_str('id', 36);

                if ($nama === '') { $session->setFlashdata('error', 'Nama kelas wajib diisi.'); return redirect()->back(); }
                if (! preg_match('/^[a-zA-Z0-9\s\-]+$/', $nama)) { $session->setFlashdata('error', 'Nama kelas tidak boleh mengandung karakter khusus.'); return redirect()->back(); }

                $dup = $db->table('kelas')->select('id')->where('nama', $nama);
                if ($id !== '') {
                    $dup->where('id !=', $id);
                }
                if ($dup->get()->getRowArray()) { $session->setFlashdata('error', 'Nama kelas sudah digunakan.'); return redirect()->back(); }

                if ($waliKelasId) {
                    $guru = $db->table('users')->select('id')->where('id', $waliKelasId)->where('role', 'GURU')->where('is_active', 1)->get()->getRowArray();
                    if (! $guru) { $session->setFlashdata('error', 'Wali kelas tidak valid.'); return redirect()->back(); }

                    $kelasLain = $db->table('kelas')->select('id')->where('wali_kelas_id', $waliKelasId);
                    if ($id !== '') {
                        $kelasLain->where('id !=', $id);
                    }
                    if ($kelasLain->get()->getRowArray()) { $session->setFlashdata('error', 'Guru tersebut sudah menjadi wali kelas lain.'); return redirect()->back(); }
                }

                if ($action === 'add') {
                    $db->query('INSERT INTO kelas (id, nama, wali_kelas_id) VALUES (UUID(), ?, ?)', [$nama, $waliKelasId]);
                    log_audit('CREATE_KELAS', "Menambah kelas $nama");
                    $session->setFlashdata('success', "Kelas $nama berhasil ditambahkan.");
                } else {
                    if ($id === '') { $session->setFlashdata('error', 'Kelas tidak ditemukan.'); return redirect()->back(); }
                    $db->table('kelas')->where('id', $id)->update(['nama' => $nama, 'wali_kelas_id' => $waliKelasId]);
                    log_audit('UPDATE_KELAS', "Mengubah kelas $nama");
                    $session->setFlashdata('success', "Kelas $nama berhasil diperbarui.");
                }

                return redirect()->to(site_url('admin/kelas'));
            }

            if ($action === 'delete') {
                $id = post_str('id', 36);
                $kelas = $db->table('kelas')->select('id, nama')->where('id', $id)->get()->getRowArray();
                if (! $kelas) { $session->setFlashdata('error', 'Kelas tidak ditemukan.'); return redirect()->back(); }

                $jumlahSiswa = (int) $db->table('siswa')->where('kelas_id', $id)->countAllResults();
                if ($jumlahSiswa > 0) { $session->setFlashdata('error', 'Kelas tidak dapat dihapus karena masih memiliki siswa.'); return redirect()->back(); }

                $db->table('kelas')->where('id', $id)->delete();
                log_audit('DELETE_KELAS', "Menghapus kelas {$kelas['nama']}");
                $session->setFlashdata('success', "Kelas {$kelas['nama']} berhasil dihapus.");
                return redirect()->to(site_url('admin/kelas'));
            }
        }

        $kelasList = $db->query('
            SELECT k.*, u.nama as wali_kelas_nama, (SELECT COUNT(*) FROM siswa s WHERE s.kelas_id = k.id AND s.is_active = 1) as jumlah_siswa
            FROM kelas k
            LEFT JOIN users u ON k.wali_kelas_id = u.id
            ORDER BY k.nama
        ')->getResultArray();
        $guruList = $db->table('users')->select('id, nama')->where('role', 'GURU')->where('is_active', 1)->orderBy('nama', 'ASC')->get()->getResultArray();

        return view('admin/kelas', [
            'title'     => 'Data Kelas - Sikha',
            'pageTitle' => 'Data Kelas',
            'kelasList'  => $kelasList,
            'guruList'   => $guruList,
            'totalKelas' => count($kelasList),
        ]);
    }
}