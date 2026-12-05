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
                $jamMasuk = post_str('jam_masuk', 10);
                $toleransi = filter_var($request->getPost('toleransi_menit') ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1440]]);
                $jamMasukValid = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamMasuk);
                if (! $jamMasukValid || $toleransi === false) {
                    $session->setFlashdata('error', 'Pengaturan jam presensi tidak valid.');
                } else {
                    $db->query('UPDATE jam_presensi SET jam_masuk = ?, toleransi_menit = ?, updated_at = NOW() WHERE is_active = 1', [$jamMasuk, $toleransi]);
                    log_audit('UPDATE_JAM_PRESENSI', "Ubah jam masuk: $jamMasuk, toleransi: $toleransi menit");
                    $session->setFlashdata('success', 'Pengaturan jam presensi berhasil disimpan.');
                }
            } elseif ($action === 'toggle') {
                $jam = $db->query('SELECT is_active FROM jam_presensi LIMIT 1')->getRowArray();
                if ($jam) {
                    $newStatus = (int) $jam['is_active'] === 1 ? 0 : 1;
                    $db->query('UPDATE jam_presensi SET is_active = ?, updated_at = NOW()', [$newStatus]);
                    log_audit('TOGGLE_JAM_PRESENSI', $newStatus ? 'Mengaktifkan jam presensi' : 'Menonaktifkan jam presensi');
                    $session->setFlashdata('success', $newStatus ? 'Jam presensi diaktifkan.' : 'Jam presensi dinonaktifkan.');
                }
            }

            return redirect()->to(site_url('admin/jam-presensi'));
        }

        $jam = $db->query('SELECT * FROM jam_presensi LIMIT 1')->getRowArray();

        return view('admin/jam_presensi', [
            'title'     => 'Jam Presensi - Sikha',
            'pageTitle' => 'Jam Presensi',
            'jam'       => $jam,
        ]);
    }
}