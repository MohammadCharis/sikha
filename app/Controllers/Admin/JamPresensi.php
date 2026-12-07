<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\JamPresensiModel;

class JamPresensi extends BaseController
{
    public function index()
    {
        $request = $this->request;
        $session = session();
        $model   = new JamPresensiModel();

        if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
            $action = (string) $request->getPost('action');

            if ($action === 'save') {
                $id             = post_str('id', 36);
                $jamMasuk       = post_str('jam_masuk', 10);
                $jamPulang      = post_str('jam_pulang', 10) ?: null;
                $toleransi      = filter_var($request->getPost('toleransi_menit') ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1440]]);
                $jamMasukValid  = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamMasuk);
                $jamPulangValid = $jamPulang === null || preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamPulang);

                if ($id === '' || ! $jamMasukValid || ! $jamPulangValid || $toleransi === false) {
                    $session->setFlashdata('error', 'Pengaturan jam presensi tidak valid.');

                    return redirect()->back();
                }

                $model->update($id, [
                    'jam_masuk'       => $jamMasuk,
                    'toleransi_menit' => (int) $toleransi,
                    'jam_pulang'      => $jamPulang,
                ]);
                log_audit('UPDATE_JAM_PRESENSI', "Ubah jam masuk: {$jamMasuk}, toleransi: {$toleransi} menit");
                $session->setFlashdata('success', 'Pengaturan jam presensi berhasil disimpan.');
            } elseif ($action === 'toggle') {
                $id  = post_str('id', 36);
                $jam = $model->select('id, is_active')->find($id);
                if ($jam) {
                    $newStatus = (int) $jam['is_active'] === 1 ? 0 : 1;
                    $model->update($id, ['is_active' => $newStatus]);
                    log_audit('TOGGLE_JAM_PRESENSI', $newStatus ? 'Mengaktifkan jam presensi' : 'Menonaktifkan jam presensi');
                    $session->setFlashdata('success', $newStatus ? 'Jam presensi diaktifkan.' : 'Jam presensi dinonaktifkan.');
                }
            }

            return redirect()->to(site_url('admin/jam-presensi'));
        }

        return view('admin/jam_presensi', [
            'title'     => 'Jam Presensi - Sikha',
            'pageTitle' => 'Jam Presensi',
            'jamList'   => $model->listAll(),
        ]);
    }
}
