<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use App\Models\UserModel;

class Kelas extends BaseController
{
    public function index()
    {
        $request    = $this->request;
        $session    = session();
        $kelasModel = new KelasModel();
        $userModel  = new UserModel();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'add' || $action === 'edit') {
                $nama        = post_str('nama', 100);
                $waliKelasId = post_str('wali_kelas_id', 36) ?: null;
                $id          = post_str('id', 36);

                if ($nama === '') {
                    $session->setFlashdata('error', 'Nama kelas wajib diisi.');

                    return redirect()->back();
                }
                if (! preg_match('/^[a-zA-Z0-9\s\-]+$/', $nama)) {
                    $session->setFlashdata('error', 'Nama kelas tidak boleh mengandung karakter khusus.');

                    return redirect()->back();
                }
                if ($kelasModel->nameExists($nama, $id ?: null)) {
                    $session->setFlashdata('error', 'Nama kelas sudah digunakan.');

                    return redirect()->back();
                }

                if ($waliKelasId) {
                    $guru = $userModel->where(['id' => $waliKelasId, 'role' => 'GURU', 'is_active' => 1])->first();
                    if (! $guru) {
                        $session->setFlashdata('error', 'Wali kelas tidak valid.');

                        return redirect()->back();
                    }
                    if ($kelasModel->waliAssignedToOther($waliKelasId, $id ?: null)) {
                        $session->setFlashdata('error', 'Guru tersebut sudah menjadi wali kelas lain.');

                        return redirect()->back();
                    }
                }

                if ($action === 'add') {
                    $kelasModel->insert(['nama' => $nama, 'wali_kelas_id' => $waliKelasId]);
                    log_audit('CREATE_KELAS', "Menambah kelas {$nama}");
                    $session->setFlashdata('success', "Kelas {$nama} berhasil ditambahkan.");
                } else {
                    if ($id === '') {
                        $session->setFlashdata('error', 'Kelas tidak ditemukan.');

                        return redirect()->back();
                    }
                    $kelasModel->update($id, ['nama' => $nama, 'wali_kelas_id' => $waliKelasId]);
                    log_audit('UPDATE_KELAS', "Mengubah kelas {$nama}");
                    $session->setFlashdata('success', "Kelas {$nama} berhasil diperbarui.");
                }

                return redirect()->to(site_url('admin/kelas'));
            }

            if ($action === 'delete') {
                $id    = post_str('id', 36);
                $kelas = $kelasModel->select('id, nama')->find($id);
                if (! $kelas) {
                    $session->setFlashdata('error', 'Kelas tidak ditemukan.');

                    return redirect()->back();
                }

                $jumlahSiswa = (new SiswaModel())->where('kelas_id', $id)->countAllResults();
                if ($jumlahSiswa > 0) {
                    $session->setFlashdata('error', 'Kelas tidak dapat dihapus karena masih memiliki siswa.');

                    return redirect()->back();
                }

                $kelasModel->delete($id);
                log_audit('DELETE_KELAS', "Menghapus kelas {$kelas['nama']}");
                $session->setFlashdata('success', "Kelas {$kelas['nama']} berhasil dihapus.");

                return redirect()->to(site_url('admin/kelas'));
            }
        }

        $kelasList = $kelasModel->listWithWali();

        return view('admin/kelas', [
            'title'      => 'Data Kelas - Sikha',
            'pageTitle'  => 'Data Kelas',
            'kelasList'  => $kelasList,
            'guruList'   => $userModel->activeGuruList(),
            'totalKelas' => count($kelasList),
        ]);
    }
}
