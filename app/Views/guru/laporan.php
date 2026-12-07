<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-header">

    <div>
        <h1 class="page-title">Laporan Presensi</h1>
        <?php if (count($presensiList) > 0): ?>
            <?php
            $qs = 'bulan=' . rawurlencode($bulan) . '&amp;tahun=' . rawurlencode($tahun)
                . '&amp;tanggal_mulai=' . rawurlencode($tanggal_mulai) . '&amp;tanggal_selesai=' . rawurlencode($tanggal_selesai);
            ?>
            <details class="export-menu" id="exportMenu">
                <summary class="btn btn-success h-10 px-4 text-sm rounded-lg gap-2">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    Export
                    <svg class="chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="export-menu-list">
                    <a href="?export=excel&amp;<?= $qs ?>"><span class="dot dot-excel"></span> Excel (.xlsx)</a>
                    <a href="?export=word&amp;<?= $qs ?>"><span class="dot dot-word"></span> Word (.docx)</a>
                    <a href="?export=pdf&amp;<?= $qs ?>"><span class="dot dot-pdf"></span> PDF (.pdf)</a>
                </div>
            </details>
            <script>
                (function () {
                    var m = document.getElementById('exportMenu');
                    if (!m) return;
                    function closeMenu() { if (m.open) m.removeAttribute('open'); }

                    // klik di luar menu
                    document.addEventListener('click', function (e) { if (!m.contains(e.target)) closeMenu(); });
                    // tombol Esc
                    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
                    // scroll halaman (capture = true supaya scroll di dalam panel/container juga terdeteksi)
                    window.addEventListener('scroll', closeMenu, true);
                    // ubah ukuran layar / rotasi HP
                    window.addEventListener('resize', closeMenu);
                    // setelah memilih salah satu format
                    m.querySelectorAll('a').forEach(function (a) {
                        a.addEventListener('click', function () { setTimeout(closeMenu, 100); });
                    });
                })();
            </script>
        <?php endif; ?>
    </div>

    <?php if (count($presensiList) > 0): ?>

        <a href="?export=excel&amp;bulan=<?= rawurlencode($bulan) ?>&amp;tahun=<?= rawurlencode($tahun) ?>&amp;tanggal_mulai=<?= rawurlencode($tanggal_mulai) ?>&amp;tanggal_selesai=<?= rawurlencode($tanggal_selesai) ?>"
            class="btn btn-success h-10 px-4 text-sm rounded-lg gap-2">

            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                <polyline points="14 2 14 8 20 8" />
                <line x1="16" y1="13" x2="8" y2="13" />
                <line x1="16" y1="17" x2="8" y2="17" />
            </svg>
            Export Excel
        </a>
    <?php endif; ?>
</div>

<div class="card animate-in mb-4">
    <div class="card-body">
        <form method="GET" action="" class="flex items-end gap-3 flex-wrap">
            <div>
                <label class="label">Tgl Mulai</label>
                <input type="date" name="tanggal_mulai" class="input" value="<?= e($tanggal_mulai) ?>">

            </div>

            <div>
                <label class="label">Tgl Selesai</label>
                <input type="date" name="tanggal_selesai" class="input" value="<?= e($tanggal_selesai) ?>">

            </div>

            <div>

                <label class="label">Bulan</label>

                <select name="bulan" class="input">

                    <?php for ($i = 1; $i <= 12; $i++):
                        $b = str_pad($i, 2, '0', STR_PAD_LEFT); ?>

                        <option value="<?= $b ?>" <?= $bulan === $b ? 'selected' : '' ?>><?= month_name_id($i) ?></option>

                    <?php endfor; ?>

                </select>

            </div>

            <div>

                <label class="label">Tahun</label>

                <input type="number" name="tahun" class="input" value="<?= e($tahun) ?>" min="2020" max="2099">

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

                            <td class="font-mono text-sm font-medium"><?= e($p['nis']) ?></td>

                            <td class="font-semibold"><?= e($p['nama_siswa']) ?></td>

                            <td>

                                <span
                                    class="badge badge-<?= match ($p['status']) {
                                        'HADIR' => 'success', 'IZIN' => 'info', 'SAKIT' => 'warning', 'ALFA' => 'error', 'TERLAMBAT' => 'warning', default => 'secondary',
                                    } ?>">

                                    <?= e($p['status']) ?>

                                </span>

                            </td>

                            <td><?= $p['jam_datang'] ? date('H:i', strtotime($p['jam_datang'])) : '-' ?></td>

                            <td><?= $p['jam_pulang'] ? date('H:i', strtotime($p['jam_pulang'])) : '-' ?></td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada data presensi.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?= $this->endSection() ?>