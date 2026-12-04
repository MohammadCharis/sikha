<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('ADMIN');

function siswaListRedirect(): never
{
    $params = [];
    $search = postString('filter_search', 100);
    $kelas = postString('filter_kelas_id', 36);
    $page = max(1, (int)($_POST['filter_page'] ?? 1));
    if ($search !== '') $params['search'] = $search;
    if ($kelas !== '') $params['kelas_id'] = $kelas;
    if ($page > 1) $params['page'] = $page;
    redirect(appUrl('admin/siswa.php' . ($params ? '?' . http_build_query($params) : '')));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();
    if (in_array($_POST['action'], ['add', 'edit'])) {
        $nis = postString('nis', 50); $nama = postString('nama', 150); $kelas_id = postString('kelas_id', 36);
        $jk = postString('jenis_kelamin', 20);
        $tempat_lahir = postString('tempat_lahir', 100) ?: null;
        $tanggal_lahir = postString('tanggal_lahir', 10) ?: null;
        $alamat = postString('alamat', 5000) ?: null;

        if ($nama === '') abortRequest('Nama lengkap siswa tidak boleh kosong.');
        if (preg_match('/[0-9]/', $nama)) abortRequest('Nama siswa tidak boleh mengandung angka.');
        if (!preg_match("/^[a-zA-Z\s\.\'\-]+$/", $nama)) abortRequest('Nama siswa tidak boleh mengandung karakter khusus.');

        if ($nis === '') abortRequest('NIS tidak boleh kosong.');
        if (!ctype_digit($nis)) abortRequest('NIS harus berupa angka.');
        if (str_contains($nis, ' ')) abortRequest('NIS tidak boleh menggunakan spasi.');

        if ($jk === '' || !in_array($jk, ['LAKI_LAKI', 'PEREMPUAN'], true)) abortRequest('Jenis kelamin wajib dipilih.');
        if ($kelas_id === '') abortRequest('Kelas wajib dipilih.');

        $duplicate = $pdo->prepare('SELECT id FROM siswa WHERE nis = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$nis, postString('id', 36)]);
        if ($duplicate->fetchColumn()) abortRequest('NIS sudah digunakan.');

        if ($tanggal_lahir && !isValidDate($tanggal_lahir)) abortRequest('Tanggal lahir tidak valid.');
        $kelasCheck = $pdo->prepare('SELECT id FROM kelas WHERE id = ?');
        $kelasCheck->execute([$kelas_id]);
        if (!$kelasCheck->fetchColumn()) abortRequest('Kelas tidak ditemukan.');

        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($_POST['action'] === 'add') {
            $qr = bin2hex(random_bytes(20));
            $stmt = $pdo->prepare("INSERT INTO siswa (id, nis, nama, kelas_id, qr_code, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, is_active) VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nis, $nama, $kelas_id, $qr, $jk, $tempat_lahir, $tanggal_lahir, $alamat, $is_active]);
            logAudit($pdo, 'CREATE_SISWA', "Menambah siswa $nama");
            setFlash('success', "Siswa $nama berhasil ditambahkan.");
        } else {
            $id = postString('id', 36);
            if ($id === '') abortRequest('Siswa tidak ditemukan.', 404);
            $stmt = $pdo->prepare("UPDATE siswa SET nis=?, nama=?, kelas_id=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, alamat=?, is_active=? WHERE id=?");
            $stmt->execute([$nis, $nama, $kelas_id, $jk, $tempat_lahir, $tanggal_lahir, $alamat, $is_active, $id]);
            logAudit($pdo, 'UPDATE_SISWA', "Mengubah siswa $nama");
            setFlash('success', "Data siswa $nama berhasil diperbarui.");
        }
        siswaListRedirect();
    }
    if ($_POST['action'] === 'delete') {
        $id = postString('id', 36);
        $target = $pdo->prepare('SELECT id, nama FROM siswa WHERE id = ? LIMIT 1');
        $target->execute([$id]);
        $siswa = $target->fetch();
        if (!$siswa) abortRequest('Siswa tidak ditemukan.', 404);
        $presensi = $pdo->prepare('SELECT id FROM presensi WHERE siswa_id = ? LIMIT 1');
        $presensi->execute([$id]);
        if ($presensi->fetchColumn()) abortRequest('Siswa tidak dapat dihapus karena memiliki riwayat presensi. Nonaktifkan siswa dari form edit jika diperlukan.');
        $pdo->prepare('DELETE FROM siswa WHERE id = ?')->execute([$id]);
        logAudit($pdo, 'DELETE_SISWA', "Menghapus siswa {$siswa['nama']}");
        setFlash('success', "Siswa {$siswa['nama']} berhasil dihapus.");
        siswaListRedirect();
    }
    if ($_POST['action'] === 'reset_qr') {
        $qr = bin2hex(random_bytes(20));
        $pdo->prepare("UPDATE siswa SET qr_code = ? WHERE id = ?")->execute([$qr, postString('id', 36)]);
        logAudit($pdo, 'RESET_QR_SISWA', 'Reset QR siswa');
        setFlash('success', 'Kode QR siswa berhasil diperbarui.');
        siswaListRedirect();
    }
}

// Pencarian & filter
$search = getString('search', 100);
$filterKelas = getString('kelas_id', 36);
$where = "1=1";
$params = [];
if ($search) {
    $where .= " AND (s.nama LIKE ? OR s.nis LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterKelas) {
    $where .= " AND s.kelas_id = ?";
    $params[] = $filterKelas;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE $where");
$countStmt->execute($params);
$totalSiswa = (int)$countStmt->fetchColumn();

// Pagination: 25 baris per halaman agar DOM tetap ringan.
$perPage = 25;
$totalPages = max(1, (int)ceil($totalSiswa / $perPage));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;

$siswaList = $pdo->prepare("SELECT s.*, k.nama as nama_kelas FROM siswa s JOIN kelas k ON s.kelas_id = k.id WHERE $where ORDER BY s.nama LIMIT $perPage OFFSET $offset");
$siswaList->execute($params);
$siswaList = $siswaList->fetchAll();

$kelasList = $pdo->query("SELECT id, nama as nama_kelas FROM kelas ORDER BY nama")->fetchAll();
$firstRow = $totalSiswa > 0 ? $offset + 1 : 0;
$lastRow = min($offset + $perPage, $totalSiswa);

$pageParams = [];
if ($search !== '') $pageParams['search'] = $search;
if ($filterKelas !== '') $pageParams['kelas_id'] = $filterKelas;
$pageBase = ($pageParams ? '?' . http_build_query($pageParams) . '&page=' : '?page=');
include '../includes/header.php';
?>

<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Data Siswa</h1>
            <p class="page-desc"><?= number_format($totalSiswa) ?> siswa terdaftar<?php if ($totalSiswa > 0): ?> · menampilkan <?= $firstRow ?>–<?= $lastRow ?><?php endif; ?></p>
        </div>
        <button class="btn btn-primary h-10 px-4 text-sm rounded-lg gap-2" onclick="openModalSiswa(false)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Siswa
        </button>
    </div>

    <!-- Toolbar: Search + Filter -->
    <div class="toolbar-row">
        <div class="relative flex-1 max-w-xs">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.34-4.34"/></svg>
            <input class="input pl-9" placeholder="Cari nama atau NIS..." type="text" id="searchInput" value="<?= escape($search) ?>" title="Ketik lalu tekan Enter untuk mencari">
        </div>
        <select class="input max-w-[180px]" id="filterKelas" onchange="filterTable()">
            <option value="">Semua Kelas</option>
            <?php foreach ($kelasList as $k): ?>
            <option value="<?= $k['id'] ?>" <?= $filterKelas === $k['id'] ? 'selected' : '' ?>><?= escape($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Table -->
    <div class="card p-0">
        <div class="table-container border-0">
            <table class="table table-fixed">
                <colgroup>
                    <col style="width:4rem">
                    <col style="width:9rem">
                    <col>
                    <col style="width:9rem">
                    <col style="width:7rem">
                    <col style="width:5rem">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="siswaTableBody">
                    <?php if (count($siswaList) === 0): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding:2.5rem 1rem;">Belum ada data siswa</td></tr>
                    <?php endif; ?>
                    <?php $i = $offset + 1; foreach ($siswaList as $s): ?>
                    <tr>
                        <td class="text-muted text-center"><?= $i ?></td>
                        <td class="font-mono text-sm"><?= escape($s['nis']) ?></td>
                        <td class="font-medium text-main"><?= escape($s['nama']) ?></td>
                        <td class="text-muted"><?= escape($s['nama_kelas']) ?></td>
                        <td>
                            <span class="badge <?= $s['is_active'] ? 'badge-success' : 'badge-secondary' ?>"><?= $s['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
                        </td>
                        <td class="text-center">
                            <div class="dot-menu">
                                <button class="dot-menu-trigger" onclick="toggleDotMenu(this, 'menuSiswa<?= $s['id'] ?>')" aria-label="Aksi">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                </button>
                                <div class="dot-menu-items" id="menuSiswa<?= $s['id'] ?>">
                                    <button class="dot-menu-item" style="color:var(--color-warning);" onclick='openModalSiswa(<?= jsonForHtml($s) ?>); closeAllDotMenus();'>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        Edit
                                    </button>
                                    <form method="POST" style="margin:0;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="filter_search" value="<?= escape($search) ?>">
                                        <input type="hidden" name="filter_kelas_id" value="<?= escape($filterKelas) ?>">
                                        <input type="hidden" name="filter_page" value="<?= $page ?>">
                                        <input type="hidden" name="action" value="reset_qr">
                                        <input type="hidden" name="id" value="<?= escape($s['id']) ?>">
                                        <button type="submit" class="dot-menu-item" style="color:var(--color-primary);" onclick="closeAllDotMenus();">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                            Reset QR
                                        </button>
                                    </form>
                                    <button type="button" class="dot-menu-item text-error" onclick='openDeleteSiswaModal(<?= jsonForHtml($s['id']) ?>, <?= jsonForHtml($s['nama']) ?>); closeAllDotMenus();'>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php $i++; endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <a class="page-link <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= escape($pageBase . max(1, $page - 1)) ?>" aria-label="Halaman sebelumnya">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
    </a>
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
    <a class="page-link <?= $p === $page ? 'active' : '' ?>" href="<?= escape($pageBase . $p) ?>"><?= $p ?></a>
    <?php endfor; ?>
    <a class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= escape($pageBase . min($totalPages, $page + 1)) ?>" aria-label="Halaman berikutnya">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
</div>
<?php endif; ?>


<div class="modal-overlay" id="modalDeleteSiswa">
    <div class="modal-content">
        <form method="POST">
            <?= csrfField() ?>
            <div class="modal-header">
                <h5>Hapus Siswa</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalDeleteSiswa')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="filter_search" value="<?= escape($search) ?>">
                <input type="hidden" name="filter_kelas_id" value="<?= escape($filterKelas) ?>">
                <input type="hidden" name="filter_page" value="<?= $page ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteSiswaId">
                <p>Yakin ingin menghapus siswa <strong id="deleteSiswaNama"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
                <p class="text-muted text-sm mt-2">Siswa dengan riwayat presensi tidak dapat dihapus; gunakan status nonaktif pada form edit.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalDeleteSiswa')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modalSiswa">
    <div class="modal-content wide" style="max-height:90vh;display:flex;flex-direction:column;">
        <form method="POST" style="display:flex;flex-direction:column;min-height:0;">
            <?= csrfField() ?>
            <div class="modal-header">
                <h5 id="modalTitle">Tambah Siswa</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalSiswa')">&times;</button>
            </div>
            <div class="modal-body" style="overflow-y:auto;flex:1;min-height:0;">
                <input type="hidden" name="filter_search" value="<?= escape($search) ?>">
                <input type="hidden" name="filter_kelas_id" value="<?= escape($filterKelas) ?>">
                <input type="hidden" name="filter_page" value="<?= $page ?>">
                <input type="hidden" name="action" value="add" id="formAction">
                <input type="hidden" name="id" id="formId">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    <div>
                        <label class="label">NIS <span class="required">*</span></label>
                        <input type="text" class="input" name="nis" id="formNis" required pattern="[0-9]+" inputmode="numeric" title="NIS harus berupa angka">
                    </div>
                    <div>
                        <label class="label">Kelas <span class="required">*</span></label>
                        <select class="input" name="kelas_id" id="formKelas" required>
                            <option value="">Pilih...</option>
                            <?php foreach ($kelasList as $k): ?>
                            <option value="<?= $k['id'] ?>"><?= escape($k['nama_kelas']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="label">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" class="input" name="nama" id="formNama" required>
                    </div>
                    <div>
                        <label class="label">Jenis Kelamin <span class="required">*</span></label>
                        <select class="input" name="jenis_kelamin" id="formJk" required>
                            <option value="">Pilih...</option>
                            <option value="LAKI_LAKI">Laki-Laki</option>
                            <option value="PEREMPUAN">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Tanggal Lahir</label>
                        <input type="date" class="input" name="tanggal_lahir" id="formTgl">
                    </div>
                    <div>
                        <label class="label">Tempat Lahir</label>
                        <input type="text" class="input" name="tempat_lahir" id="formTempat">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="form-check mb-0">
                            <input type="checkbox" class="form-check-input" name="is_active" id="formActive" checked>
                            <span class="form-check-label">Siswa Aktif</span>
                        </label>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="label">Alamat</label>
                        <textarea class="input" name="alamat" id="formAlamat" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalSiswa')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openDeleteSiswaModal(id, nama) {
    document.getElementById('deleteSiswaId').value = id;
    document.getElementById('deleteSiswaNama').innerText = nama;
    document.getElementById('modalDeleteSiswa').classList.add('show');
}
function openModalSiswa(data) {
    var modal = document.getElementById('modalSiswa');
    document.getElementById('modalTitle').innerText = data ? 'Edit Siswa' : 'Tambah Siswa';
    document.getElementById('formAction').value = data ? 'edit' : 'add';
    document.getElementById('formId').value = data ? data.id : '';
    document.getElementById('formNis').value = data ? data.nis : '';
    document.getElementById('formNama').value = data ? data.nama : '';
    document.getElementById('formKelas').value = data ? data.kelas_id : '';
    document.getElementById('formJk').value = data ? (data.jenis_kelamin || '') : '';
    document.getElementById('formTempat').value = data ? (data.tempat_lahir || '') : '';
    document.getElementById('formTgl').value = data ? (data.tanggal_lahir || '') : '';
    document.getElementById('formAlamat').value = data ? (data.alamat || '') : '';
    document.getElementById('formActive').checked = data ? data.is_active == 1 : true;
    modal.classList.add('show');
}
function filterTable() {
    var search = document.getElementById('searchInput').value;
    var kelas = document.getElementById('filterKelas').value;
    var url = new URL(window.location.href);
    if (search) url.searchParams.set('search', search);
    else url.searchParams.delete('search');
    if (kelas) url.searchParams.set('kelas_id', kelas);
    else url.searchParams.delete('kelas_id');
    window.location.href = url.toString();
}
// Enter key triggers search
document.getElementById('searchInput').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') filterTable();
});
</script>

<?php include '../includes/footer.php'; ?>
