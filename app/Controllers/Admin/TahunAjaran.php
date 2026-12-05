<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class TahunAjaran extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $request = $this->request;
        $session = session();
if (strtolower($request->getMethod()) === 'post' && $request->getPost('action') !== null) {
    // csrf handled by CI4 filter
    if ($request->getPost('action') === 'add' || $request->getPost('action') === 'edit') {
        $tahun = post_str('tahun', 20);
        $semester = post_str('semester', 10);
        $tanggal_mulai = post_str('tanggal_mulai', 10);
        $tanggal_selesai = post_str('tanggal_selesai', 10);
        $is_active = $request->getPost('is_active') !== null ? 1 : 0;
        if (!preg_match('/^\d{4}\/\d{4}$/', $tahun) || !in_array($semester, ['GANJIL', 'GENAP'], true)
            || !is_valid_date($tanggal_mulai) || !is_valid_date($tanggal_selesai) || $tanggal_mulai > $tanggal_selesai) {
            session()->setFlashdata('error', 'Data tahun ajaran tidak valid.'); return redirect()->back();
        }
        $duplicate = $pdo->prepare('SELECT id FROM tahun_ajaran WHERE tahun = ? AND semester = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$tahun, $semester, post_str('id', 36)]);
        if ($duplicate->fetchColumn()) { session()->setFlashdata('error', 'Tahun ajaran dan semester tersebut sudah ada.'); return redirect()->back(); }
        $pdo->beginTransaction();
        try {
            if ($is_active) $pdo->query("UPDATE tahun_ajaran SET is_active = 0");
            if ($request->getPost('action') === 'add') {
                $stmt = $pdo->prepare("INSERT INTO tahun_ajaran (id, tahun, semester, tanggal_mulai, tanggal_selesai, is_active) VALUES (UUID(), ?, ?, ?, ?, ?)");
                $stmt->execute([$tahun, $semester, $tanggal_mulai, $tanggal_selesai, $is_active]);
            } else {
                $stmt = $pdo->prepare("UPDATE tahun_ajaran SET tahun=?, semester=?, tanggal_mulai=?, tanggal_selesai=?, is_active=? WHERE id=?");
                $stmt->execute([$tahun, $semester, $tanggal_mulai, $tanggal_selesai, $is_active, post_str('id', 36)]);
            }
            log_audit( 'SIMPAN_TAHUN_AJARAN', 'Menyimpan tahun ajaran ' . $tahun . ' ' . $semester);
            session()->setFlashdata('success', 'Tahun ajaran ' . $tahun . ' ' . $semester . ' berhasil disimpan.');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        return redirect()->to(site_url('admin/tahun-ajaran'));
    }
}

$tahunList = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY tahun DESC, semester DESC")->fetchAll();

        return view('admin/tahun_ajaran', [
            'title' => 'Tahun Ajaran - Sikha',
            'pageTitle' => 'Tahun Ajaran',
            'pdo' => $pdo,
        ] + get_defined_vars());
    }
}


