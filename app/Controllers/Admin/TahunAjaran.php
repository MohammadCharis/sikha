<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class TahunAjaran extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $request = $this->request;
        $session = session();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'add' || $action === 'edit') {
                $tahun = post_str('tahun', 20);
                $semester = post_str('semester', 10);
                $tanggalMulai = post_str('tanggal_mulai', 10);
                $tanggalSelesai = post_str('tanggal_selesai', 10);
                $aktif = $request->getPost('is_active') !== null ? 1 : 0;
                $id = post_str('id', 36);

                if ($tahun === '' || ! preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
                    $session->setFlashdata('error', 'Format tahun ajaran harus seperti 2025/2026.');
                    return redirect()->back();
                }
                [$startYear, $endYear] = array_map('intval', explode('/', $tahun));
                if ($endYear !== $startYear + 1) {
                    $session->setFlashdata('error', 'Tahun ajaran harus berurutan, contoh 2025/2026.');
                    return redirect()->back();
                }
                if (! in_array($semester, ['GANJIL', 'GENAP'], true)) { $session->setFlashdata('error', 'Semester tidak valid.'); return redirect()->back(); }
                if (! is_valid_date($tanggalMulai) || ! is_valid_date($tanggalSelesai)) { $session->setFlashdata('error', 'Tanggal mulai/selesai tidak valid.'); return redirect()->back(); }
                if ($tanggalSelesai < $tanggalMulai) { $session->setFlashdata('error', 'Tanggal selesai harus setelah tanggal mulai.'); return redirect()->back(); }

                $dup = $db->table('tahun_ajaran')->select('id')->where('tahun', $tahun)->where('semester', $semester);
                if ($id !== '') {
                    $dup->where('id !=', $id);
                }
                if ($dup->get()->getRowArray()) { $session->setFlashdata('error', 'Tahun ajaran/semester sudah ada.'); return redirect()->back(); }

                $data = [
                    'tahun'          => $tahun,
                    'semester'       => $semester,
                    'tanggal_mulai'  => $tanggalMulai,
                    'tanggal_selesai'=> $tanggalSelesai,
                    'is_active'      => $aktif,
                ];

                $db->transStart();
                if ($aktif) {
                    $q = $db->table('tahun_ajaran')->set('is_active', 0);
                    if ($id !== '') $q->where('id !=', $id);
                    $q->update();
                }

                if ($action === 'add') {
                    $db->query('INSERT INTO tahun_ajaran (id, tahun, semester, tanggal_mulai, tanggal_selesai, is_active) VALUES (UUID(), ?, ?, ?, ?, ?)', [
                        $tahun, $semester, $tanggalMulai, $tanggalSelesai, $aktif,
                    ]);
                    log_audit('CREATE_TAHUN_AJARAN', "Menambah tahun ajaran $tahun $semester");
                    $session->setFlashdata('success', "Tahun ajaran $tahun $semester berhasil ditambahkan.");
                } else {
                    if ($id === '') { $session->setFlashdata('error', 'Tahun ajaran tidak ditemukan.'); return redirect()->back(); }
                    $db->table('tahun_ajaran')->where('id', $id)->update($data);
                    log_audit('UPDATE_TAHUN_AJARAN', "Mengubah tahun ajaran $tahun $semester");
                    $session->setFlashdata('success', "Tahun ajaran $tahun $semester berhasil diperbarui.");
                }
                $db->transComplete();

                return redirect()->to(site_url('admin/tahun-ajaran'));
            }

            if ($action === 'delete') {
                $id = post_str('id', 36);
                $ta = $db->table('tahun_ajaran')->select('id, tahun, semester, is_active')->where('id', $id)->get()->getRowArray();
                if (! $ta) { $session->setFlashdata('error', 'Tahun ajaran tidak ditemukan.'); return redirect()->back(); }
                if ((int) $ta['is_active'] === 1) { $session->setFlashdata('error', 'Tahun ajaran aktif tidak dapat dihapus.'); return redirect()->back(); }
                $jumlahPresensi = (int) $db->table('presensi')->where('tahun_ajaran_id', $id)->countAllResults();
                if ($jumlahPresensi > 0) { $session->setFlashdata('error', 'Tahun ajaran tidak dapat dihapus karena sudah dipakai data presensi.'); return redirect()->back(); }
                $db->table('tahun_ajaran')->where('id', $id)->delete();
                log_audit('DELETE_TAHUN_AJARAN', "Menghapus tahun ajaran {$ta['tahun']} {$ta['semester']}");
                $session->setFlashdata('success', "Tahun ajaran {$ta['tahun']} {$ta['semester']} berhasil dihapus.");
                return redirect()->to(site_url('admin/tahun-ajaran'));
            }
        }

        $tahunList = $db->table('tahun_ajaran')->orderBy('is_active', 'DESC')->orderBy('tahun', 'DESC')->orderBy('semester', 'ASC')->get()->getResultArray();

        return view('admin/tahun_ajaran', [
            'title'     => 'Tahun Ajaran - Sikha',
            'pageTitle' => 'Tahun Ajaran',
            'tahunList' => $tahunList,
        ]);
    }
}