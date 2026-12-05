<?php

require_once '../config/database.php';

require_once '../includes/functions.php';

requireRole('GURU');



$stmt = $pdo->prepare("SELECT id, nama FROM kelas WHERE wali_kelas_id = ? LIMIT 1");

$stmt->execute([$_SESSION['user_id']]);

$kelas = $stmt->fetch();



if (!$kelas) {

    die("<div style='padding:2rem;text-align:center;color:var(--color-error);font-weight:500;'>Anda belum terdaftar sebagai wali kelas.</div>");

}



[$bulan, $tahun, $startDate, $endDate] = reportPeriod(getString('bulan', 2), getString('tahun', 4));

$tanggal_mulai = getString('tanggal_mulai', 10);

$tanggal_selesai = getString('tanggal_selesai', 10);

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) {

    $startDate = $tanggal_mulai;

    $endDate = $tanggal_selesai;

}

$export = getString('export', 20);



if ($export === 'excel') {

    function excelCell(mixed $value): string {

        $value = (string)$value;

        if (preg_match('/^[=+\-@]/', $value)) $value = "'" . $value;

        return escape($value);

    }

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');

    header('Content-Disposition: attachment; filename="laporan_presensi_' . $bulan . '_' . $tahun . '.xls"');

    echo "\xEF\xBB\xBF<meta charset='UTF-8'><table border='1'>

        <tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr>";

    $stmt = $pdo->prepare("SELECT p.*, s.nama as nama_siswa, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE s.kelas_id = ? AND p.tanggal BETWEEN ? AND ? ORDER BY p.tanggal DESC, s.nama ASC");

    $stmt->execute([$kelas['id'], $startDate, $endDate]);

    while ($r = $stmt->fetch()) {

        echo '<tr><td>' . excelCell($r['tanggal']) . '</td><td>' . excelCell($r['nis']) . '</td><td>' . excelCell($r['nama_siswa'])

            . '</td><td>' . excelCell($r['nama_kelas']) . '</td><td>' . excelCell($r['status']) . '</td><td>'

            . excelCell($r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '') . '</td><td>'

            . excelCell($r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '') . '</td><td>'

            . excelCell($r['keterangan'] ?? '') . '</td></tr>';

    }

    echo "</table>";

    exit;

}

$presensiList = $pdo->prepare("

    SELECT p.*, s.nama as nama_siswa, s.nis

    FROM presensi p

    JOIN siswa s ON p.siswa_id = s.id

    WHERE s.kelas_id = ? AND p.tanggal BETWEEN ? AND ?

    ORDER BY p.tanggal DESC, s.nama ASC

");

$presensiList->execute([$kelas['id'], $startDate, $endDate]);

$presensiList = $presensiList->fetchAll();



include '../includes/header.php';

?>



<div class="page-header">

    <div>

        <h1 class="page-title">Laporan Presensi</h1>

        <?php if ($tanggal_mulai && $tanggal_selesai): ?>

        <p class="page-desc">Kelas <?= escape($kelas['nama']) ?> – <?= count($presensiList) ?> data | Rentang: <?= escape($tanggal_mulai) ?> s.d. <?= escape($tanggal_selesai) ?></p>

        <?php else: ?>

        <p class="page-desc">Kelas <?= escape($kelas['nama']) ?> – <?= count($presensiList) ?> data | <?= monthNameIndonesian((int)$bulan) ?> <?= escape($tahun) ?></p>

        <?php endif; ?>

    </div>

    <?php if (count($presensiList) > 0): ?>

    <a href="?export=excel&amp;bulan=<?= rawurlencode($bulan) ?>&amp;tahun=<?= rawurlencode($tahun) ?>&amp;tanggal_mulai=<?= rawurlencode($tanggal_mulai) ?>&amp;tanggal_selesai=<?= rawurlencode($tanggal_selesai) ?>" class="btn btn-success h-10 px-4 text-sm rounded-lg gap-2">

        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>

        Export Excel

    </a>

    <?php endif; ?>

</div>



<div class="card animate-in mb-4">

    <div class="card-body">

        <form method="GET" action="" class="flex items-end gap-3 flex-wrap">

            <div>

                <label class="label">Tgl Mulai</label>

                <input type="date" name="tanggal_mulai" class="input" value="<?= escape($tanggal_mulai) ?>">

            </div>

            <div>

                <label class="label">Tgl Selesai</label>

                <input type="date" name="tanggal_selesai" class="input" value="<?= escape($tanggal_selesai) ?>">

            </div>

            <div>

                <label class="label">Bulan</label>

                <select name="bulan" class="input">

                    <?php for($i=1; $i<=12; $i++): $b = str_pad($i, 2, '0', STR_PAD_LEFT); ?>

                        <option value="<?= $b ?>" <?= $bulan === $b ? 'selected' : '' ?>><?= monthNameIndonesian($i) ?></option>

                    <?php endfor; ?>

                </select>

            </div>

            <div>

                <label class="label">Tahun</label>

                <input type="number" name="tahun" class="input" value="<?= escape($tahun) ?>" min="2020" max="2099">

            </div>

            <div>

                <button type="submit" class="btn btn-primary h-10 px-4 text-sm rounded-lg">Filter</button>

            </div>

        </form>

    </div>

</div>



<div class="card">

    <div class="card-body p-0">

        <table class="table">

            <thead>

                <tr>

                    <th>Tanggal</th>

                    <th>NIS</th>

                    <th>Nama</th>

                    <th>Status</th>

                    <th>Jam Datang</th>

                    <th>Jam Pulang</th>

                </tr>

            </thead>

            <tbody>

                <?php if (count($presensiList) > 0): ?>

                    <?php foreach ($presensiList as $p): ?>

                    <tr class="animate-in" style="animation-delay: 0ms;">

                        <td class="text-muted"><?= date('d/m/Y', strtotime($p['tanggal'])) ?></td>

                        <td class="font-mono text-sm font-medium"><?= escape($p['nis']) ?></td>

                        <td class="font-semibold"><?= escape($p['nama_siswa']) ?></td>

                        <td>

                            <span class="badge badge-<?= match($p['status']) { 'HADIR' => 'success', 'IZIN' => 'info', 'SAKIT' => 'warning', 'ALFA' => 'error', 'TERLAMBAT' => 'warning', default => 'secondary' } ?>">

                                <?= escape($p['status']) ?>

                            </span>

                        </td>

                        <td><?= $p['jam_datang'] ? date('H:i', strtotime($p['jam_datang'])) : '-' ?></td>

                        <td><?= $p['jam_pulang'] ? date('H:i', strtotime($p['jam_pulang'])) : '-' ?></td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data presensi.</td></tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>



<?php include '../includes/footer.php'; ?>

