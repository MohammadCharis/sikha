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
                $nama = post_str('nama', 50);
                $aktif = $request->getPost('is_active') !== null ? 1 : 0;
                $id = post_str('id', 36);

                if ($nama === '' || ! preg_match('/^\d{4}\/\d{4}$/', $nama)) {
                    $session->setFlashdata('error', 'Format tahun ajaran harus seperti 2025/2026.');
                    return redirect()->back();
                }
                [$startYear, $endYear] = array_map('intval', explode('/', $nama));
                if ($endYear !== $startYear + 1) {
                    $session->setFlashdata('error', 'Tahun ajaran harus berurutan, contoh 2025/2026.');
                    return redirect()->back();
                }

                $dup = $db->table('tahun_ajaran')->select('id')->where('nama', $nama);
                if ($id !== '') {
                    $dup->where('id !=', $id);
                }
                if ($dup->get()->getRowArray()) { $session->setFlashdata('error', 'Tahun ajaran sudah ada.'); return redirect()->back(); }

                if ($action === 'add') {
                    $db->transStart();
                    if ($aktif) {
                        $db->table('tahun_ajaran')->set('is_active', 0)->update();
                    }
                    $db->query('INSERT INTO tahun_ajaran (id, nama, is_active) VALUES (UUID(), ?, ?)', [$nama, $aktif]);
                    $db->transComplete();
                    log_audit('CREATE_TAHUN_AJARAN', "Menambah tahun ajaran $nama");
                    $session->setFlashdata('success', "Tahun ajaran $nama berhasil ditambahkan.");
                } else {
                    if ($id === '') { $session->setFlashdata('error', 'Tahun ajaran tidak ditemukan.'); return redirect()->back(); }
                    $db->transStart();
                    if ($aktif) {
                        $db->table('tahun_ajaran')->where('id !=', $id)->set('is_active', 0)->update();
                    }
                    $db->table('tahun_ajaran')->where('id', $id)->update(['nama' => $nama, 'is_active' => $aktif]);
                    $db->transComplete();
                    log_audit('UPDATE_TAHUN_AJARAN', "Mengubah tahun ajaran $nama");
                    $session->setFlashdata('success', "Tahun ajaran $nama berhasil diperbarui.");
                }

                return redirect()->to(site_url('admin/tahun-ajaran'));
            }

            if ($action === 'delete') {
                $id = post_str('id', 36);
                $ta = $db->table('tahun_ajaran')->select('id, nama, is_active')->where('id', $id)->get()->getRowArray();
                if (! $ta) { $session->setFlashdata('error', 'Tahun ajaran tidak ditemukan.'); return redirect()->back(); }
                if ((int) $ta['is_active'] === 1) { $session->setFlashdata('error', 'Tahun ajaran aktif tidak dapat dihapus.'); return redirect()->back(); }

                $jumlahPresensi = (int) $db->table('presensi')->where('tahun_ajaran_id', $id)->countAllResults();
                if ($jumlahPresensi > 0) { $session->setFlashdata('error', 'Tahun ajaran tidak dapat dihapus karena sudah dipakai data presensi.'); return redirect()->back(); }

                $db->table('tahun_ajaran')->where('id', $id)->delete();
                log_audit('DELETE_TAHUN_AJARAN', "Menghapus tahun ajaran {$ta['nama']}");
                $session->setFlashdata('success', "Tahun ajaran {$ta['nama']} berhasil dihapus.");
                return redirect()->to(site_url('admin/tahun-ajaran'));
            }
        }

        $taList = $db->table('tahun_ajaran')->orderBy('is_active', 'DESC')->orderBy('nama', 'DESC')->get()->getResultArray();

        return view('admin/tahun_ajaran', [
            'title'     => 'Tahun Ajaran - Sikha',
            'pageTitle' => 'Tahun Ajaran',
            'taList'    => $taList,
        ]);
    }
}