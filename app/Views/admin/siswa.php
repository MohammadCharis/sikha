<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Data Siswa</h1>
            <p class="page-desc"><?= number_format($totalSiswa) ?> siswa terdaftar<?php if ($totalSiswa > 0): ?> - menampilkan <?= $firstRow ?>-<?= $lastRow ?><?php endif; ?></p>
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
            <input class="input pl-9" placeholder="Cari nama atau NIS..." type="text" id="searchInput" value="<?= e($search) ?>" title="Ketik lalu tekan Enter untuk mencari">
        </div>
        <select class="input max-w-[180px]" id="filterKelas" onchange="filterTable()">
            <option value="">Semua Kelas</option>
            <?php foreach ($kelasList as $k): ?>
            <option value="<?= $k['id'] ?>" <?= $filterKelas === $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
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
                    <?php $i = $offset + 1;

foreach ($siswaList as $s): ?>
                    <tr>
                        <td class="text-muted text-center"><?= $i ?></td>
                        <td class="font-mono text-sm"><?= e($s['nis']) ?></td>
                        <td class="font-medium text-main"><?= e($s['nama']) ?></td>
                        <td class="text-muted"><?= e($s['nama_kelas']) ?></td>
                        <td>
                            <span class="badge <?= $s['is_active'] ? 'badge-success' : 'badge-secondary' ?>"><?= $s['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
                        </td>
                        <td class="text-center">
                            <div class="dot-menu">
                                <button class="dot-menu-trigger" onclick="toggleDotMenu(this, 'menuSiswa<?= $s['id'] ?>')" aria-label="Aksi">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                </button>
                                <div class="dot-menu-items" id="menuSiswa<?= $s['id'] ?>">
                                    <button class="dot-menu-item" style="color:var(--color-warning);" onclick='openModalSiswa(<?= json_for_html($s) ?>); closeAllDotMenus();'>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        Edit
                                    </button>
                                    <form method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="filter_search" value="<?= e($search) ?>">
                                        <input type="hidden" name="filter_kelas_id" value="<?= e($filterKelas) ?>">
                                        <input type="hidden" name="filter_page" value="<?= $page ?>">
                                        <input type="hidden" name="action" value="reset_qr">
                                        <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                        <button type="submit" class="dot-menu-item" style="color:var(--color-primary);" onclick="closeAllDotMenus();">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                            Reset QR
                                        </button>
                                    </form>
                                    <button type="button" class="dot-menu-item text-error" onclick='openDeleteSiswaModal(<?= json_for_html($s['id']) ?>, <?= json_for_html($s['nama']) ?>); closeAllDotMenus();'>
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
    <a class="page-link <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e($pageBase . max(1, $page - 1)) ?>" aria-label="Halaman sebelumnya">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
    </a>
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
    <a class="page-link <?= $p === $page ? 'active' : '' ?>" href="<?= e($pageBase . $p) ?>"><?= $p ?></a>
    <?php endfor; ?>
    <a class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= e($pageBase . min($totalPages, $page + 1)) ?>" aria-label="Halaman berikutnya">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
</div>
<?php endif; ?>

<div class="modal-overlay" id="modalDeleteSiswa">
    <div class="modal-content">
        <form method="POST">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5>Hapus Siswa</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalDeleteSiswa')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="filter_search" value="<?= e($search) ?>">
                <input type="hidden" name="filter_kelas_id" value="<?= e($filterKelas) ?>">
                <input type="hidden" name="filter_page" value="<?= $page ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteSiswaId">
                <p>Yakin ingin menghapus siswa <strong id="deleteSiswaNama"></strong>?</p>
                <p class="text-muted text-sm mt-2">Siswa keluar: gunakan <strong>Nonaktifkan</strong> lewat Edit agar riwayat presensi tetap aman. Hapus permanen hanya untuk data salah; riwayat presensi siswa ini juga ikut terhapus.</p>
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
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 id="modalTitle">Tambah Siswa</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalSiswa')">&times;</button>
            </div>
            <div class="modal-body" style="overflow-y:auto;flex:1;min-height:0;">
                <input type="hidden" name="filter_search" value="<?= e($search) ?>">
                <input type="hidden" name="filter_kelas_id" value="<?= e($filterKelas) ?>">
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
                            <option value="<?= $k['id'] ?>"><?= e($k['nama_kelas']) ?></option>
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

<?= $this->endSection() ?>
