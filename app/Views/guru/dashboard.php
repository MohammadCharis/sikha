<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<?php
$statusMeta = [
    'HADIR'     => ['label' => 'Hadir', 'class' => 'badge-success', 'soft' => 'background:#dcfce7;color:#166534;'],
    'TERLAMBAT' => ['label' => 'Telat', 'class' => 'badge-warning', 'soft' => 'background:#fef3c7;color:#92400e;'],
    'IZIN'      => ['label' => 'Izin', 'class' => 'badge-info', 'soft' => 'background:#dbeafe;color:#1e40af;'],
    'SAKIT'     => ['label' => 'Sakit', 'class' => 'badge-secondary', 'soft' => 'background:#ede9fe;color:#5b21b6;'],
    'ALFA'      => ['label' => 'Alfa', 'class' => 'badge-danger', 'soft' => 'background:#fee2e2;color:#991b1b;'],
];
$totalStatus = max(0, (int) ($totalSiswaWali ?? 0));
$sudah       = (int) ($sudahPresensi ?? 0);
$belum       = (int) ($belumPresensi ?? 0);
$progress    = $totalStatus > 0 ? (int) round(($sudah / $totalStatus) * 100) : 0;
?>
<div class="space-y-4 animate-in">
    <div class="card p-6 animate-in" style="background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 50%,#2563eb 100%);color:#fff;border:none;border-radius:1rem;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
        <div>
            <p style="margin:0;font-size:clamp(1.75rem,4vw,2.75rem);font-weight:800;line-height:1.1;"><?= e($kelasNama ?? '-') ?></p>
            <p style="margin-top:.5rem;font-size:.875rem;color:#cbd5e2;"><?= e(date_indonesian()) ?></p>
        </div>
        <div style="font-size:.75rem;color:#fff;font-weight:600;padding:.45rem .8rem;background:rgba(255,255,255,.15);border-radius:.5rem;">Hari ini</div>
    </div>

    <?php if (empty($kelasId)): ?>
    <div style="margin-top:1rem;padding:1rem;border-radius:.75rem;background:rgba(255,255,255,.12);color:#cbd5e2;">
        Akun guru ini belum terhubung ke kelas. Minta admin menetapkan Anda sebagai wali kelas.
    </div>
    <?php else: ?>
    <div style="margin-top:1.25rem;">
        <div style="display:flex;justify-content:space-between;font-size:.8rem;color:#e2e8f0;gap:1rem;margin-bottom:.5rem;">
            <span><?= number_format($sudah) ?> dari <?= number_format($totalStatus) ?> siswa</span>
            <span style="color:#fff;font-weight:600;"><?= $progress ?>% tercatat</span>
        </div>
        <div style="width:100%;height:8px;background:rgba(255,255,255,.15);border-radius:999px;overflow:hidden;">
            <div style="height:100%;width:<?= $progress ?>%;background:linear-gradient(90deg,#2563eb,#06b6d4);border-radius:999px;"></div>
        </div>
    </div>
    <?php endif; ?>
</div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="card stat-card p-3 shadow-none">
            <div class="stat-icon bg-primary-50 text-primary-dark">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div class="min-w-0">
                <div class="stat-label">Siswa Aktif</div>
                <div class="stat-value"><?= number_format($totalStatus) ?></div>
            </div>
        </div>
        <div class="card stat-card p-3 shadow-none">
            <div class="stat-icon bg-success-bg text-success-text">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="min-w-0">
                <div class="stat-label">Sudah Presensi</div>
                <div class="stat-value"><?= number_format($sudah) ?></div>
            </div>
        </div>
        <div class="card stat-card p-3 shadow-none">
            <div class="stat-icon" style="background:#fff7ed;color:#c2410c;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
            <div class="min-w-0">
                <div class="stat-label">Belum Presensi</div>
                <div class="stat-value"><?= number_format($belum) ?></div>
            </div>
        </div>
        <div class="card stat-card p-3 shadow-none">
            <div class="stat-icon bg-info-bg text-info-text">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
            </div>
            <div class="min-w-0">
                <div class="stat-label">Hadir + Telat</div>
                <div class="stat-value"><?= number_format(($statusCounts['HADIR'] ?? 0) + ($statusCounts['TERLAMBAT'] ?? 0)) ?></div>
            </div>
        </div>
    </div>


    <div class="card animate-in animate-in-delay-2">
        <div class="card-header">
            <h5 class="card-title">Akses Cepat</h5>
        </div>
        <div class="card-body" style="display:flex;gap:0.75rem;flex-wrap:wrap;">
            <a href="<?= site_url('guru/presensi-manual') ?>" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                Presensi Manual
            </a>
            <a href="<?= site_url('guru/presensi-qr') ?>" class="btn btn-ghost">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><circle cx="12" cy="12" r="1"/></svg>
                Scan QR
            </a>
            <a href="<?= site_url('guru/laporan') ?>" class="btn btn-ghost">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Laporan
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 animate-in animate-in-delay-3">
        <div class="card h-full flex flex-col">
            <div class="card-header" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;">
                <h5 class="card-title">Belum Presensi</h5>
                <span class="badge" style="background:#fff7ed;color:#c2410c;"><?= number_format($belum) ?> siswa</span>
            </div>
            <div class="card-body p-0 flex-1 overflow-hidden" style="min-height:0;">
                <div style="max-height:400px;overflow-y:auto;">
                    <table class="table">
                        <thead class="sticky-top bg-white z-10">
                            <tr style="position:sticky;top:0;z-index:10;background:#fff;">
                                <th>Siswa</th>
                                <th>NIS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (! empty($kelasId)): ?>
                                <?php foreach (($belumPresensiList ?? []) as $s): ?>
                                <tr>
                                    <td><?= e($s['nama']) ?></td>
                                    <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.8125rem;"><?= e($s['nis']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($belumPresensiList)): ?>
                                <tr><td colspan="2" class="text-center text-muted py-3">Semua siswa sudah punya status presensi.</td></tr>
                                <?php endif; ?>
                            <?php else: ?>
                                <tr><td colspan="2" class="text-center text-muted py-3">Anda belum menjadi wali kelas.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card h-full flex flex-col">
            <div class="card-header" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;">
                <h5 class="card-title">Presensi Hari Ini</h5>
                <span class="badge" style="background:#eff6ff;color:#1d4ed8;"><?= number_format($sudah) ?> tercatat</span>
            </div>
            <div class="card-body p-0 flex-1 overflow-hidden" style="min-height:0;">
                <div style="max-height:400px;overflow-y:auto;">
                    <table class="table">
                        <thead class="sticky-top bg-white z-10">
                            <tr style="position:sticky;top:0;z-index:10;background:#fff;">
                                <th>Siswa</th>
                                <th>Status</th>
                                <th>Jam</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (! empty($kelasId)): ?>
                                <?php foreach (($hariIni ?? []) as $h): ?>
                                <?php $meta = $statusMeta[$h['status'] ?? ''] ?? ['label' => $h['status'] ?? '-', 'class' => 'badge-secondary', 'soft' => 'background:#f1f5f9;color:#475569;']; ?>
                                <tr>
                                    <td><?= e($h['nama']) ?></td>
                                    <td><span class="badge <?= e($meta['class']) ?>" style="<?= $meta['soft'] ?>"><?= e($meta['label']) ?></span></td>
                                    <td><?= $h['jam_datang'] ? date('H:i', strtotime((string) $h['jam_datang'])) : '-' ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($hariIni)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada presensi hari ini.</td></tr>
                                <?php endif; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">Anda belum menjadi wali kelas.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
