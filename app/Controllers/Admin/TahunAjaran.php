<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PresensiModel;
use App\Models\TahunAjaranModel;

class TahunAjaran extends BaseController
{
    public function index()
    {
        $request       = $this->request;
        $session       = session();
        $model         = new TahunAjaranModel();
        $presensiModel = new PresensiModel();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'add' || $action === 'edit') {
                $tahun          = post_str('tahun', 20);
                $semester       = post_str('semester', 10);
                $tanggalMulai   = post_str('tanggal_mulai', 10);
                $tanggalSelesai = post_str('tanggal_selesai', 10);
                $aktif          = $request->getPost('is_active') !== null ? 1 : 0;
                $id             = post_str('id', 36);

                if ($tahun === '' || ! preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
                    $session->setFlashdata('error', 'Format tahun ajaran harus seperti 2025/2026.');

                    return redirect()->back();
                }
                [$startYear, $endYear] = array_map('intval', explode('/', $tahun));
                if ($endYear !== $startYear + 1) {
                    $session->setFlashdata('error', 'Tahun ajaran harus berurutan, contoh 2025/2026.');

                    return redirect()->back();
                }
                if (! in_array($semester, ['GANJIL', 'GENAP'], true)) {
                    $session->setFlashdata('error', 'Semester tidak valid.');

                    return redirect()->back();
                }
                if (! is_valid_date($tanggalMulai) || ! is_valid_date($tanggalSelesai)) {
                    $session->setFlashdata('error', 'Tanggal mulai/selesai tidak valid.');

                    return redirect()->back();
                }
                if ($tanggalSelesai < $tanggalMulai) {
                    $session->setFlashdata('error', 'Tanggal selesai harus setelah tanggal mulai.');

                    return redirect()->back();
                }
                if ($model->existsForSemester($tahun, $semester, $id ?: null)) {
                    $session->setFlashdata('error', 'Tahun ajaran/semester sudah ada.');

                    return redirect()->back();
                }

                $data = [
                    'tahun'           => $tahun,
                    'semester'        => $semester,
                    'tanggal_mulai'   => $tanggalMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                    'is_active'       => $aktif,
                ];

                $db = db_connect();
                $db->transStart();
                if ($aktif) {
                    $model->deactivateOthers($id ?: null);
                }
                if ($action === 'add') {
                    $model->insert($data);
                    log_audit('CREATE_TAHUN_AJARAN', "Menambah tahun ajaran {$tahun} {$semester}");
                    $session->setFlashdata('success', "Tahun ajaran {$tahun} {$semester} berhasil ditambahkan.");
                } else {
                    if ($id === '') {
                        $session->setFlashdata('error', 'Tahun ajaran tidak ditemukan.');

                        return redirect()->back();
                    }
                    $model->update($id, $data);
                    log_audit('UPDATE_TAHUN_AJARAN', "Mengubah tahun ajaran {$tahun} {$semester}");
                    $session->setFlashdata('success', "Tahun ajaran {$tahun} {$semester} berhasil diperbarui.");
                }
                $db->transComplete();

                return redirect()->to(site_url('admin/tahun-ajaran'));
            }

            if ($action === 'delete') {
                $id = post_str('id', 36);
                $ta = $model->select('id, tahun, semester, is_active')->find($id);
                if (! $ta) {
                    $session->setFlashdata('error', 'Tahun ajaran tidak ditemukan.');

                    return redirect()->back();
                }
                if ((int) $ta['is_active'] === 1) {
                    $session->setFlashdata('error', 'Tahun ajaran aktif tidak dapat dihapus.');

                    return redirect()->back();
                }
                if ($presensiModel->countForTahunAjaran($id) > 0) {
                    $session->setFlashdata('error', 'Tahun ajaran tidak dapat dihapus karena sudah dipakai data presensi.');

                    return redirect()->back();
                }
                $model->delete($id);
                log_audit('DELETE_TAHUN_AJARAN', "Menghapus tahun ajaran {$ta['tahun']} {$ta['semester']}");
                $session->setFlashdata('success', "Tahun ajaran {$ta['tahun']} {$ta['semester']} berhasil dihapus.");

                return redirect()->to(site_url('admin/tahun-ajaran'));
            }
        }

        return view('admin/tahun_ajaran', [
            'title'     => 'Tahun Ajaran - Sikha',
            'pageTitle' => 'Tahun Ajaran',
            'tahunList' => $model->listAll(),
        ]);
    }
}
