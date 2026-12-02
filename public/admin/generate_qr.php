<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('ADMIN');

$kelasList = $pdo->query("SELECT * FROM kelas ORDER BY nama")->fetchAll();

$siswaList = [];
$selectedKelas = getString('kelas_id', 36);

if ($selectedKelas) {
    $stmt = $pdo->prepare("SELECT s.*, k.nama as nama_kelas FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE s.kelas_id = ? AND s.is_active = 1 ORDER BY s.nama");
    $stmt->execute([$selectedKelas]);
    $siswaList = $stmt->fetchAll();
}

include '../includes/header.php';
?>

<div class="page-header d-print-none">
    <div>
        <h1 class="page-title">Kartu QR Siswa</h1>
        <p class="page-desc">Desain dan cetak kartu presensi QR siswa</p>
    </div>
    <?php if(count($siswaList) > 0): ?>
    <button class="btn btn-success" id="printBtn" onclick="printCards()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Cetak Kartu QR
    </button>
    <?php endif; ?>
</div>

<div class="card animate-in mb-4 d-print-none">
    <div class="card-body">
        <form method="GET" action="" class="flex items-end gap-3 flex-wrap">
            <div class="flex-1" style="min-width:200px;">
                <label class="label">Pilih Kelas</label>
                <select name="kelas_id" class="input" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach ($kelasList as $k): ?>
                    <option value="<?= escape($k['id']) ?>" <?= $selectedKelas === $k['id'] ? 'selected' : '' ?>><?= escape($k['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary h-10 px-4 text-sm rounded-lg">Tampilkan Siswa</button>
            </div>
        </form>
    </div>
</div>

<?php if(count($siswaList) > 0): ?>
<style>
    @page { size: A4 portrait; margin: 8mm; }

    .qr-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        container-type: inline-size;
    }

    .qr-cell {
        min-width: 0;
        aspect-ratio: 54 / 85.6;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .qr-card {
        /* 1% lebar kartu; grid 1 container, jadi tidak ada 25 container query. */
        --card-u: calc(0.25cqw - 0.12px);
        /* Kartu tetap memakai Plus Jakarta Sans sesuai desain Figma. */
        --font-family-heading: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        display: flex;
        flex-direction: column;
        width: 100%;
        aspect-ratio: 54 / 85.6;
        overflow: hidden;
        background: #fff;
        border: calc(var(--card-u) * 0.370) solid #e5e7eb;
        border-radius: calc(var(--card-u) * 5.926);
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.10);
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .qr-card-header {
        display: flex;
        flex: 0 0 calc(var(--card-u) * 40);
        align-items: center;
        gap: calc(var(--card-u) * 4.074);
        box-sizing: border-box;
        min-height: 0;
        padding: calc(var(--card-u) * 4.444) calc(var(--card-u) * 5.185);
        background: #0a7d34;
        border-bottom: calc(var(--card-u) * 1.852) solid #ffe500;
        overflow: hidden;
    }

    .qr-card-logo {
        flex: 0 0 auto;
        width: calc(var(--card-u) * 25.185);
        height: calc(var(--card-u) * 29.259);
        padding: calc(var(--card-u) * 1.481);
        box-sizing: border-box;
        background: #fff;
        border-radius: calc(var(--card-u) * 2.593);
        overflow: hidden;
    }

    .qr-card-logo-inner {
        position: relative;
        width: 100%;
        height: 100%;
        overflow: hidden;
    }

    .qr-card-logo img {
        position: absolute;
        top: -17.07%;
        left: -29.79%;
        width: 158.51%;
        height: 133.83%;
        max-width: none;
        object-fit: fill;
    }

    .qr-card-heading {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: calc(var(--card-u) * 1.111);
        min-width: 0;
    }

    .qr-card-kicker {
        margin: 0;
        color: #ffe500;
        font-family: var(--font-family-heading);
        font-size: calc(var(--card-u) * 4.074);
        font-weight: 700;
        line-height: 1.05;
        letter-spacing: 0.01em;
        text-transform: uppercase;
    }

    .qr-card-school {
        margin: 0;
        color: #fff;
        font-family: var(--font-family-heading);
        font-size: calc(var(--card-u) * 7.407);
        font-weight: 700;
        line-height: 1.0;
        letter-spacing: 0.01em;
        text-transform: uppercase;
    }

    .qr-card-address {
        margin: calc(var(--card-u) * 0.4) 0 0;
        color: #fff;
        font-family: var(--font-family-body);
        font-size: calc(var(--card-u) * 3.519);
        font-weight: 500;
        line-height: 1.1;
    }

    .qr-card-body {
        display: flex;
        flex: 1;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: calc(var(--card-u) * 5.926);
        box-sizing: border-box;
        min-height: 0;
        padding: calc(var(--card-u) * 7.407) calc(var(--card-u) * 7.407) calc(var(--card-u) * 5.926);
        overflow: hidden;
    }

    .qr-code-box {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        width: calc(var(--card-u) * 64.444);
        height: calc(var(--card-u) * 64.444);
        padding: calc(var(--card-u) * 4.074);
        box-sizing: border-box;
        background: #fff;
        border: calc(var(--card-u) * 0.370) solid #e5e7eb;
        border-radius: calc(var(--card-u) * 3.704);
        overflow: hidden;
    }

    .qr-code-box > div {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
    }

    .qr-code-box canvas,
    .qr-code-box img {
        display: block;
        width: 100% !important;
        height: 100% !important;
    }

    .qr-data {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: calc(var(--card-u) * 2.222);
        width: 100%;
        text-align: center;
    }

    .qr-name {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin: 0;
        color: #111827;
        font-family: var(--font-family-heading);
        font-size: calc(var(--card-u) * 6.296);
        font-weight: 700;
        line-height: 1.05;
    }

    .qr-kelas {
        margin: 0;
        color: #0a7d34;
        font-family: var(--font-family-body);
        font-size: calc(var(--card-u) * 4.444);
        font-weight: 500;
        line-height: 1.05;
    }

    .qr-nis {
        margin: 0;
        color: #6b7280;
        font-family: var(--font-family-body);
        font-size: calc(var(--card-u) * 4.074);
        font-weight: 400;
        line-height: 1.05;
    }

    .qr-card-footer {
        display: flex;
        flex: 0 0 calc(var(--card-u) * 10.741);
        align-items: center;
        justify-content: center;
        min-height: 0;
        padding: 0 calc(var(--card-u) * 2);
        box-sizing: border-box;
        color: #6b7280;
        font-family: var(--font-family-body);
        font-size: calc(var(--card-u) * 3.333);
        font-weight: 500;
        text-align: center;
        background: #f3f4f6;
    }

    @media (max-width: 1100px) {
        .qr-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .qr-card { --card-u: calc(0.333333cqw - 0.106667px); }
    }

    @media (max-width: 820px) {
        .qr-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .qr-card { --card-u: calc(0.5cqw - 0.08px); }
    }

    @media (max-width: 540px) {
        .qr-grid { grid-template-columns: 1fr; }
        .qr-card { --card-u: 1cqw; }
    }

    @media print {
        html, body { height: auto !important; overflow: visible !important; background: #fff !important; }
        .layout-wrapper, .main-content, .content-area, #root {
            display: block !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
        }
        .main-content { margin-left: 0 !important; }
        .content-area { padding: 0 !important; }

        body * { visibility: hidden; }
        #print-area, #print-area * { visibility: visible; }
        #print-area {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            background: #fff;
        }

        .qr-grid {
            grid-template-columns: repeat(4, 42.5mm);
            justify-content: center;
            gap: 3mm;
        }

        .qr-cell {
            aspect-ratio: auto;
        }

        .qr-card {
            --card-u: 0.425mm;
            width: 42.5mm;
            border-width: 0.2mm;
            border-radius: 2.8mm;
            box-shadow: none;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .qr-card-header, .qr-card-footer {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div id="print-area">
    <div class="qr-grid">
        <?php foreach ($siswaList as $idx => $s): ?>
        <div class="qr-cell" data-qr-cell>
        <template>
        <article class="qr-card">
            <div class="qr-card-header">
                <div class="qr-card-logo">
                    <div class="qr-card-logo-inner">
                        <img src="<?= appUrl('assets/logo-sdi-khadijah-192.webp') ?>" width="192" height="192" alt="Logo SD Islam Khadijah">
                    </div>
                </div>
                <div class="qr-card-heading">
                    <p class="qr-card-kicker">Kartu Siswa</p>
                    <p class="qr-card-school">SD Islam<br>Khadijah</p>
                    <p class="qr-card-address">Sukorejo, Loceret, Nganjuk</p>
                </div>
            </div>
            <div class="qr-card-body">
                <div class="qr-code-box">
                    <img src="<?= escape(qrAssetUrl($s['qr_code'])) ?>" alt="QR <?= escape($s['nama']) ?>" loading="lazy" decoding="async">
                </div>
                <div class="qr-data">
                    <p class="qr-name"><?= escape($s['nama']) ?></p>
                    <p class="qr-kelas"><?= escape($s['nama_kelas']) ?></p>
                    <p class="qr-nis">NIS: <?= escape($s['nis']) ?></p>
                </div>
            </div>
            <div class="qr-card-footer">Scan QR untuk absensi</div>
        </article>
        </template>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    var cells = Array.prototype.slice.call(document.querySelectorAll('[data-qr-cell]'));

    function fill(cell) {
        if (cell.dataset.filled) return;
        var tpl = cell.querySelector('template');
        if (!tpl) return;
        cell.appendChild(tpl.content.cloneNode(true));
        cell.dataset.filled = '1';
    }

    function fillAll() {
        cells.forEach(fill);
    }

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    fill(entry.target);
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '600px 0px' });
        cells.forEach(function (cell) { io.observe(cell); });
    } else {
        fillAll();
    }

    // Tombol Cetak: materialisasi semua kartu dulu, lalu buka dialog cetak.
    window.printCards = function () {
        fillAll();
        window.print();
    };

    // Ctrl+P / menu cetak browser: pastikan semua kartu sudah ada di DOM.
    window.addEventListener('beforeprint', fillAll);
})();
</script>

<?php include '../includes/footer.php'; ?>
