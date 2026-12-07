<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="space-y-3 p-1 sm:p-2 max-w-5xl mx-auto w-full h-full overflow-hidden">
    <div class="flex justify-between items-center shrink-0 animate-in">
        <div>
            <h2 class="text-base font-bold">Dashboard</h2>
            <p class="text-xs text-muted"><?= e(date_indonesian()) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 shrink-0 animate-in animate-in-delay-1">
        <div class="card stat-card p-2.5 shadow-none" style="border-color:var(--color-border);">
            <div class="stat-icon bg-primary-50 text-primary-dark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg></div>
            <div class="min-w-0"><div class="stat-label">Total Siswa</div><div class="stat-value"><?= number_format($totalSiswa) ?></div></div>
        </div>
        <div class="card stat-card p-2.5 shadow-none" style="border-color:var(--color-border);">
            <div class="stat-icon bg-success-bg text-success-text"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 21v-3a2 2 0 0 0-4 0v3"/><path d="M18 4.933V21"/><path d="m4 6 7.106-3.79a2 2 0 0 1 1.788 0L20 6"/><path d="m6 11-3.52 2.147a1 1 0 0 0-.48.854V19a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a1 1 0 0 0-.48-.853L18 11"/><path d="M6 4.933V21"/><circle cx="12" cy="9" r="2"/></svg></div>
            <div class="min-w-0"><div class="stat-label">Total Kelas</div><div class="stat-value"><?= number_format($totalKelas) ?></div></div>
        </div>
        <div class="card stat-card p-2.5 shadow-none" style="border-color:var(--color-border);">
            <div class="stat-icon bg-success-bg text-success-text"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg></div>
            <div class="min-w-0"><div class="stat-label">Hadir Hari Ini</div><div class="stat-value"><?= number_format($totalPresensiHariIni) ?></div></div>
        </div>
        <div class="card stat-card p-2.5 shadow-none" style="border-color:var(--color-border);">
            <div class="stat-icon bg-info-bg text-info-text"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
            <div class="min-w-0"><div class="stat-label">Total Guru</div><div class="stat-value"><?= number_format($totalGuru) ?></div></div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 shrink-0 animate-in animate-in-delay-2">
        <div class="card p-4 flex flex-col justify-between" style="height:260px;">
            <div class="flex items-center justify-between shrink-0 mb-2">
                <div><h3 class="text-sm font-bold">Tren Kehadiran Mingguan</h3><p class="text-sm text-muted">Persentase kehadiran 6 pekan terakhir</p></div>
                <div class="flex items-center gap-2 text-sm font-semibold text-muted"><div class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-primary"></span><span>Pekan Ini</span></div></div>
            </div>
            <?php
            $points = [];
$labels             = [];
$chartW             = 500;
$chartH             = 150;
$paddingTop         = 15;
$paddingBottom      = 25;
$paddingLeft        = 45;
$paddingRight       = 30;
$plotW              = $chartW - $paddingLeft - $paddingRight;
$plotH              = $chartH - $paddingTop - $paddingBottom;
$count              = count($trenData);

foreach ($trenData as $i => $d) {
    $x        = $paddingLeft + ($i / max($count - 1, 1)) * $plotW;
    $y        = $paddingTop + ((100 - $d['value']) / 100) * $plotH;
    $points[] = "{$x},{$y}";
    $labels[] = ['x' => $x, 'label' => $d['week']];
}
$pathD = 'M ' . implode(' L ', $points);
?>
            <div class="relative w-full flex-1 overflow-visible">
                <svg viewBox="0 0 <?= $chartW ?> <?= $chartH ?>" class="w-full h-full">
                    <?php foreach ([20, 50, 80] as $pct): $gy = $paddingTop + ((100 - $pct) / 100) * $plotH; ?>
                    <line x1="<?= $paddingLeft ?>" y1="<?= $gy ?>" x2="<?= $chartW - $paddingRight ?>" y2="<?= $gy ?>" stroke="#E7E7EE" stroke-width="1" stroke-dasharray="3 3"/>
                    <text x="<?= $paddingLeft - 5 ?>" y="<?= $gy + 3 ?>" text-anchor="end" class="text-sm fill-text-muted font-medium"><?= $pct ?>%</text>
                    <?php endforeach; ?>
                    <path d="<?= $pathD ?>" fill="none" stroke="#007AFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <?php foreach ($points as $pt): [$x, $y] = explode(',', $pt); ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="4" fill="#007AFF" stroke="#fff" stroke-width="1.5"/><?php endforeach; ?>
                    <?php foreach ($labels as $lb): ?><text x="<?= $lb['x'] ?>" y="<?= $chartH - 5 ?>" text-anchor="middle" class="text-sm fill-text-muted font-medium"><?= e($lb['label']) ?></text><?php endforeach; ?>
                </svg>
            </div>
        </div>

<div class="card p-4 flex flex-col justify-between" style="height:260px;">
    <div class="flex items-center justify-between shrink-0 mb-2">
        <h3 class="text-sm font-bold">Metode &amp; Distribusi</h3>
    </div>
    <div class="flex-1 flex flex-col justify-center">
        <div class="space-y-3">
            <?php foreach ([['Metode: Scan Kartu QR', $pctScan, 'bg-primary'], ['Metode: Presensi Manual', $pctManual, 'bg-secondary'], ['Laki-laki', $pctLaki, 'bg-success'], ['Perempuan', $pctPerempuan, 'bg-primary-light']] as [$label, $pct, $bar]): ?>
            <div class="space-y-1">
                <div class="flex items-center justify-between text-sm"><span class="font-semibold text-muted"><?= e($label) ?></span><span class="font-bold tabular-nums"><?= $pct ?>%</span></div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full <?= $bar ?>" style="width:<?= $pct ?>%;"></div></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
    </div>
</div>
<?= $this->endSection() ?>
