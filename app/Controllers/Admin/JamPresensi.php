<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class JamPresensi extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $request = $this->request;
        $session = session();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'save') {
                $id = post_str('id', 36);
                $jamMasuk = post_str('jam_masuk', 10);
                $jamPulang = post_str('jam_pulang', 10) ?: null;
                $toleransi = filter_var($request->getPost('toleransi_menit') ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1440]]);
                $jamMasukValid = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamMasuk);
                $jamPulangValid = $jamPulang === null || preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamPulang);

                if ($id === '' || ! $jamMasukValid || ! $jamPulangValid || $toleransi === false) {
                    $session->setFlashdata('error', 'Pengaturan jam presensi tidak valid.');
                    return redirect()->back();
                }

                $db->table('jam_presensi')->where('id', $id)->update([
                    'jam_masuk'       => $jamMasuk,
                    'toleransi_menit' => (int) $toleransi,
                    'jam_pulang'      => $jamPulang,
                ]);
                log_audit('UPDATE_JAM_PRESENSI', "Ubah jam masuk: $jamMasuk, toleransi: $toleransi menit");
                $session->setFlashdata('success', 'Pengaturan jam presensi berhasil disimpan.');
            } elseif ($action === 'toggle') {
                $id = post_str('id', 36);
                $jam = $db->table('jam_presensi')->select('id, is_active')->where('id', $id)->get()->getRowArray();
                if ($jam) {
                    $newStatus = (int) $jam['is_active'] === 1 ? 0 : 1;
                    $db->table('jam_presensi')->where('id', $id)->update(['is_active' => $newStatus]);
                    log_audit('TOGGLE_JAM_PRESENSI', $newStatus ? 'Mengaktifkan jam presensi' : 'Menonaktifkan jam presensi');
                    $session->setFlashdata('success', $newStatus ? 'Jam presensi diaktifkan.' : 'Jam presensi dinonaktifkan.');
                }
            }

            return redirect()->to(site_url('admin/jam-presensi'));
        }

        $jamList = $db->table('jam_presensi')->orderBy('jam_masuk', 'ASC')->get()->getResultArray();

        return view('admin/jam_presensi', [
            'title'     => 'Jam Presensi - Sikha',
            'pageTitle' => 'Jam Presensi',
            'jamList'   => $jamList,
        ]);
    }
}