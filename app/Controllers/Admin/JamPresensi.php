<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class JamPresensi extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
    // csrf handled by CI4 filter
    if ($request->getPost('action') === 'save') {
        $jamMasuk = post_str('jam_masuk', 8);
        $jamPulang = post_str('jam_pulang', 8) ?: null;
        $toleransi = filter_var($request->getPost('toleransi_menit') ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1440]]);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jamMasuk)
            || ($jamPulang !== null && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jamPulang)) || $toleransi === false) {
            session()->setFlashdata('error', 'Pengaturan jam presensi tidak valid.'); return redirect()->back();
        }
        $stmt = $pdo->prepare("UPDATE jam_presensi SET jam_masuk = ?, toleransi_menit = ?, jam_pulang = ? WHERE id = ?");
        $stmt->execute([$jamMasuk, $toleransi, $jamPulang, post_str('id', 36)]);
        log_audit( 'UPDATE_JAM_PRESENSI', 'Mengubah pengaturan jam presensi');
        session()->setFlashdata('success', 'Pengaturan jam presensi berhasil diperbarui.');
    } elseif ($request->getPost('action') === 'toggle') {
        $pdo->prepare("UPDATE jam_presensi SET is_active = CASE WHEN id = ? THEN 1 ELSE 0 END")->execute([post_str('id', 36)]);
        log_audit( 'AKTIFKAN_JAM_PRESENSI', 'Mengaktifkan pengaturan jam presensi');
        session()->setFlashdata('success', 'Pengaturan jam presensi berhasil diaktifkan.');
    }
    return redirect()->to(site_url('admin/jam-presensi'));
}

$jamList = $pdo->query("SELECT * FROM jam_presensi ORDER BY created_at DESC")->fetchAll();

        return view('admin/jam_presensi', [
            'title' => 'Jam Presensi - Sikha',
            'pageTitle' => 'Jam Presensi',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


