<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('ADMIN');

$kelas_id = getString('kelas_id', 36);
[$bulan, $tahun, $startDate, $endDate] = reportPeriod(getString('bulan', 2), getString('tahun', 4));
$tanggal_mulai = getString('tanggal_mulai', 10);
$tanggal_selesai = getString('tanggal_selesai', 10);
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) {
    $startDate = $tanggal_mulai;
    $endDate = $tanggal_selesai;
}
$status = getString('status', 20);
$export = getString('export', 20);
if (!in_array($status, ['', 'HADIR', 'TERLAMBAT', 'IZIN', 'SAKIT', 'ALFA'], true)) $status = '';

$where = ["p.tanggal BETWEEN ? AND ?"];
$params = [$startDate, $endDate];
if ($kelas_id) { $where[] = "s.kelas_id = ?"; $params[] = $kelas_id; }
if ($status) { $where[] = "p.status = ?"; $params[] = $status; }
$whereClause = implode(" AND ", $where);

$kelasList = $pdo->query("SELECT id, nama as nama_kelas FROM kelas ORDER BY nama")->fetchAll();
$kelasNama = 'Semua Kelas';
foreach ($kelasList as $k) { if ($k['id'] === $kelas_id) { $kelasNama = $k['nama_kelas']; break; } }
$periodeLabel = ($tanggal_mulai && $tanggal_selesai)
    ? date('d/m/Y', strtotime($startDate)) . ' s.d. ' . date('d/m/Y', strtotime($endDate))
    : monthNameIndonesian((int)$bulan) . ' ' . $tahun;

if ($export === 'excel') {
    if (ob_get_level() > 0) { ob_end_clean(); }
    function excelCell(mixed $value): string {
        $value = (string)$value;
        if (preg_match('/^[=+\-@]/', $value)) $value = "'" . $value;
        return escape($value);
    }
    $stmt = $pdo->prepare("SELECT p.*, s.nama, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE $whereClause ORDER BY p.tanggal DESC, s.nama");
    $stmt->execute($params);
    $rows = [];
    while ($r = $stmt->fetch()) {
        $rows[] = [
            'tanggal' => date('d/m/Y', strtotime($r['tanggal'])),
            'nis' => $r['nis'],
            'nama' => $r['nama'],
            'kelas' => $r['nama_kelas'],
            'status' => $r['status'],
            'jam_datang' => $r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '-',
            'jam_pulang' => $r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '-',
            'keterangan' => $r['keterangan'] ?? '-',
        ];
    }
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_presensi_' . $bulan . '_' . $tahun . '.xls"');
    echo "\xEF\xBB\xBF<meta charset='UTF-8'>";
echo '<table border="1" cellpadding="5" cellspacing="0" style="font-size:12px;">';
echo '<tr><td colspan="8" style="font-size:14px;font-weight:bold;text-align:center;background:#1e3a8a;color:#ffffff;">LAPORAN PRESENSI SISWA</td></tr>';
    echo '<tr><td colspan="8" style="text-align:center;font-weight:bold;">SDI Khadijah Sukorejo</td></tr>';
    echo '<tr><td colspan="8"><b>Periode:</b> ' . excelCell($periodeLabel) . ' &nbsp;|&nbsp; <b>Tanggal Mulai:</b> ' . excelCell($tanggal_mulai ?: date('d/m/Y', strtotime($startDate))) . ' &nbsp;|&nbsp; <b>Tanggal Selesai:</b> ' . excelCell($tanggal_selesai ?: date('d/m/Y', strtotime($endDate))) . '</td></tr>';
    echo '<tr><td colspan="8"><b>Kelas:</b> ' . excelCell($kelasNama) . ' &nbsp;|&nbsp; <b>Status:</b> ' . excelCell($status ?: 'Semua Status') . ' &nbsp;|&nbsp; <b>Total Data:</b> ' . count($rows) . '</td></tr>';
    echo '<tr><td colspan="8"></td></tr>';
    echo '<tr style="background:#f1f5f9;font-weight:bold;"><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr>';
    foreach ($rows as $r) {
        echo '<tr>'
            . '<td>' . excelCell($r['tanggal']) . '</td>'
            . '<td>' . excelCell($r['nis']) . '</td>'
            . '<td>' . excelCell($r['nama']) . '</td>'
            . '<td>' . excelCell($r['kelas']) . '</td>'
            . '<td>' . excelCell($r['status']) . '</td>'
            . '<td>' . excelCell($r['jam_datang']) . '</td>'
            . '<td>' . excelCell($r['jam_pulang']) . '</td>'
            . '<td>' . excelCell($r['keterangan']) . '</td>'
            . '</tr>';
    }
    echo '</table>';
    exit;
}

$stmt = $pdo->prepare("SELECT p.*, s.nama, s.nis, k.nama as nama_kelas FROM presensi p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE $whereClause ORDER BY p.tanggal DESC, s.nama LIMIT 500");
$stmt->execute($params);
$presensiList = $stmt->fetchAll();
include '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Presensi</h1>
        <?php if ($tanggal_mulai && $tanggal_selesai): ?>
        <p class="page-desc"><?= count($presensiList) ?> data presensi | Rentang: <?= escape($tanggal_mulai) ?> s.d. <?= escape($tanggal_selesai) ?></p>
        <?php else: ?>
        <p class="page-desc"><?= count($presensiList) ?> data presensi | <?= monthNameIndonesian((int)$bulan) ?> <?= escape($tahun) ?></p>
        <?php endif; ?>
    </div>
    <?php if (count($presensiList) > 0): ?>
    <a href="?export=excel&amp;bulan=<?= rawurlencode($bulan) ?>&amp;tahun=<?= rawurlencode($tahun) ?>&amp;tanggal_mulai=<?= rawurlencode($tanggal_mulai) ?>&amp;tanggal_selesai=<?= rawurlencode($tanggal_selesai) ?>&amp;kelas_id=<?= rawurlencode($kelas_id) ?>&amp;status=<?= rawurlencode($status) ?>" class="btn btn-success h-10 px-4 text-sm rounded-lg gap-2">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        Export Excel
    </a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="card animate-in">
    <div class="card-body">
        <form method="GET" action="" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-7 gap-3 items-end">
            <div>
                <label class="label">Kelas</label>
                <select name="kelas_id" class="input">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasList as $k): ?>
                    <option value="<?= escape($k['id']) ?>" <?= $kelas_id === $k['id'] ? 'selected' : '' ?>><?= escape($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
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
                    <?php for ($i=1; $i<=12; $i++): $b = str_pad($i, 2, '0', STR_PAD_LEFT); ?>
                    <option value="<?= $b ?>" <?= $bulan === $b ? 'selected' : '' ?>><?= monthNameIndonesian($i) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="label">Tahun</label>
                <input type="number" name="tahun" class="input" value="<?= escape($tahun) ?>" min="2020" max="2099">
            </div>
            <div>
                <label class="label">Status</label>
                <select name="status" class="input">
                    <option value="">Semua</option>
                    <option value="HADIR" <?= $status === 'HADIR' ? 'selected' : '' ?>>Hadir</option>
                    <option value="TERLAMBAT" <?= $status === 'TERLAMBAT' ? 'selected' : '' ?>>Terlambat</option>
                    <option value="IZIN" <?= $status === 'IZIN' ? 'selected' : '' ?>>Izin</option>
                    <option value="SAKIT" <?= $status === 'SAKIT' ? 'selected' : '' ?>>Sakit</option>
                    <option value="ALFA" <?= $status === 'ALFA' ? 'selected' : '' ?>>Alfa</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary w-full h-10 px-4 text-sm rounded-lg">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card animate-in">
    <div class="card-body p-0">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th>Kelas</th>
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
                        <td class="font-semibold"><?= escape($p['nama']) ?></td>
                        <td><?= escape($p['nama_kelas']) ?></td>
                        <td>
                            <?php $bc = match($p['status']) { 'HADIR' => 'badge-success', 'IZIN' => 'badge-info', 'SAKIT' => 'badge-warning', 'ALFA' => 'badge-error', 'TERLAMBAT' => 'badge-warning', default => 'badge-secondary' }; ?>
                            <span class="badge <?= $bc ?>"><?= escape($p['status']) ?></span>
                        </td>
                        <td><?= $p['jam_datang'] ? date('H:i', strtotime($p['jam_datang'])) : '-' ?></td>
                        <td><?= $p['jam_pulang'] ? date('H:i', strtotime($p['jam_pulang'])) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data presensi pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
