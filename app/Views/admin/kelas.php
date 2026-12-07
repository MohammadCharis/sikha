<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Data Kelas</h1>
            <p class="page-desc"><?= $totalKelas ?> kelas terdaftar</p>
        </div>
        <button class="btn btn-primary h-10 px-4 text-sm rounded-lg gap-2" onclick="openKelasModal(false)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Kelas
        </button>
    </div>

    <!-- Card Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <?php $delay = 0;

foreach ($kelasList as $k): ?>
        <div class="card animate-in" style="animation-delay: <?= $delay ?>ms;">
            <div class="flex items-start justify-between mb-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-primary-50 flex items-center justify-center">
                        <svg class="w-4.5 h-4.5 text-primary-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>
                    </div>
                    <h3 class="font-bold text-sm"><?= e($k['nama']) ?></h3>
                </div>
                <div class="flex gap-0.5">
                    <div class="dot-menu">
                        <button class="dot-menu-trigger" onclick="toggleDotMenu(this, 'menuKelas<?= $k['id'] ?>')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                        </button>
                        <div class="dot-menu-items" id="menuKelas<?= $k['id'] ?>">
                            <button class="dot-menu-item" style="color:var(--color-warning);" onclick='openKelasModal(<?= json_for_html(['id' => $k['id'], 'nama' => $k['nama'], 'wali_kelas_id' => $k['wali_kelas_id']]) ?>); closeAllDotMenus();'>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Edit
                            </button>
                            <button type="button" class="dot-menu-item text-error" onclick='openDeleteKelasModal(<?= json_for_html($k['id']) ?>, <?= json_for_html($k['nama']) ?>); closeAllDotMenus();'>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="space-y-1 text-sm text-text-secondary">
                <div class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>
                    <span><?= number_format($k['jumlah_siswa']) ?> siswa</span>
                </div>
                <p>Wali Kelas: <?= e($k['wali_kelas_nama'] ?? '-') ?></p>
            </div>
        </div>
        <?php $delay += 50; endforeach; ?>
    </div>
</div>

<!-- Modal Delete Kelas -->
<div class="modal-overlay" id="modalDeleteKelas">
    <div class="modal-content">
        <form method="POST">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5>Hapus Kelas</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalDeleteKelas')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteKelasId">
                <p>Yakin ingin menghapus kelas <strong id="deleteKelasNama"></strong>? Kelas yang masih memiliki siswa tidak dapat dihapus.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalDeleteKelas')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modalKelas">
    <div class="modal-content">
        <form method="POST">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 id="modalTitle">Tambah Kelas</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalKelas')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add" id="formAction">
                <input type="hidden" name="id" id="formId">
                <div class="mb-3">
                    <label class="label">Nama Kelas <span class="required">*</span></label>
                    <input type="text" class="input" name="nama" id="formNama" required>
                </div>
                <div class="mb-3">
                    <label class="label">Wali Kelas</label>
                    <select class="input" name="wali_kelas_id" id="formWali">
                        <option value="">-- Pilih --</option>
                        <?php foreach ($guruList as $g): ?>
                        <option value="<?= $g['id'] ?>"><?= e($g['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalKelas')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openDeleteKelasModal(id, nama) {
    document.getElementById('deleteKelasId').value = id;
    document.getElementById('deleteKelasNama').innerText = nama;
    document.getElementById('modalDeleteKelas').classList.add('show');
}
function openKelasModal(data) {
    var modal = document.getElementById('modalKelas');
    document.getElementById('modalTitle').innerText = data ? 'Edit Kelas' : 'Tambah Kelas';
    document.getElementById('formAction').value = data ? 'edit' : 'add';
    document.getElementById('formId').value = data ? data.id : '';
    document.getElementById('formNama').value = data ? data.nama : '';
    document.getElementById('formWali').value = data ? (data.wali_kelas_id || '') : '';
    modal.classList.add('show');
}
</script>

<?= $this->endSection() ?>
