<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('ADMIN');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();
    if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
        $username = postString('username', 100);
        $nama = postString('nama', 150);
        $role = postString('role', 10);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        if ($nama === '') abortRequest('Nama lengkap tidak boleh kosong.');
        if ($username === '') abortRequest('Username tidak boleh kosong.');
        if (str_contains($username, ' ')) abortRequest('Username tidak boleh menggunakan spasi.');
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) abortRequest('Username tidak boleh mengandung karakter khusus.');
        if (strlen($username) < 5) abortRequest('Username minimal terdiri dari 5 karakter.');
        if (!in_array($role, ['ADMIN', 'GURU'], true)) abortRequest('Role pengguna tidak valid.');

        $duplicate = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$username, postString('id', 36)]);
        if ($duplicate->fetchColumn()) abortRequest('Username sudah digunakan.');

        if ($_POST['action'] === 'add') {
            $plainPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if ($plainPassword === '') abortRequest('Password tidak boleh kosong.');
            if (strlen($plainPassword) < 8) abortRequest('Password minimal terdiri dari 8 karakter.');
            if (!preg_match('/[0-9]/', $plainPassword)) abortRequest('Password harus mengandung minimal 1 angka.');
            if (!preg_match('/[a-zA-Z]/', $plainPassword)) abortRequest('Password harus mengandung minimal 1 huruf.');
            if (str_contains($plainPassword, ' ')) abortRequest('Password tidak boleh menggunakan spasi.');
            $password = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (id, username, password, role, nama, is_active) VALUES (UUID(), ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $role, $nama, $is_active]);
            logAudit($pdo, 'CREATE_USER', "Menambah user $username");
            setFlash('success', "Pengguna $username berhasil ditambahkan.");
        } else {
            $id = postString('id', 36);
            if ($id === '') abortRequest('Pengguna tidak ditemukan.', 404);
            if ($id === $_SESSION['user_id'] && (!$is_active || $role !== 'ADMIN')) {
                abortRequest('Anda tidak dapat menonaktifkan atau menurunkan peran akun sendiri.');
            }
            if (!$is_active || $role !== 'GURU') {
                $wali = $pdo->prepare('SELECT id FROM kelas WHERE wali_kelas_id = ? LIMIT 1');
                $wali->execute([$id]);
                if ($wali->fetchColumn()) abortRequest('Lepaskan pengguna dari wali kelas sebelum mengubah peran atau menonaktifkannya.');
            }
            $newPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if ($newPassword !== '') {
                if (strlen($newPassword) < 8) abortRequest('Password minimal terdiri dari 8 karakter.');
                if (!preg_match('/[0-9]/', $newPassword)) abortRequest('Password harus mengandung minimal 1 angka.');
                if (!preg_match('/[a-zA-Z]/', $newPassword)) abortRequest('Password harus mengandung minimal 1 huruf.');
                if (str_contains($newPassword, ' ')) abortRequest('Password tidak boleh menggunakan spasi.');
                $password = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ?, nama = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$username, $password, $role, $nama, $is_active, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ?, nama = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$username, $role, $nama, $is_active, $id]);
            }
            logAudit($pdo, 'UPDATE_USER', "Mengubah user $username");
            setFlash('success', "Pengguna $username berhasil diperbarui.");
        }
        redirect(appUrl('admin/users.php'));
    }
    if ($_POST['action'] === 'delete') {
        $id = postString('id', 36);
        $target = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ? LIMIT 1');
        $target->execute([$id]);
        $user = $target->fetch();
        if (!$user) abortRequest('Pengguna tidak ditemukan.', 404);
        if ($id === $_SESSION['user_id']) abortRequest('Anda tidak dapat menghapus akun sendiri.');
        $wali = $pdo->prepare('SELECT id FROM kelas WHERE wali_kelas_id = ? LIMIT 1');
        $wali->execute([$id]);
        if ($wali->fetchColumn()) abortRequest('Lepaskan pengguna dari wali kelas sebelum menghapusnya.');
        if ($user['role'] === 'ADMIN') {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'ADMIN' AND is_active = 1")->fetchColumn();
            if ($adminCount <= 1) abortRequest('Tidak dapat menghapus admin aktif terakhir.');
        }
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        logAudit($pdo, 'DELETE_USER', "Menghapus user {$user['username']}");
        setFlash('success', "Pengguna {$user['username']} berhasil dihapus.");
        redirect(appUrl('admin/users.php'));
    }
}

$userList = $pdo->query("SELECT *, nama FROM users ORDER BY created_at DESC")->fetchAll();
include '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Data Pengguna</h1>
        <p class="page-desc"><?= count($userList) ?> pengguna terdaftar</p>
    </div>
    <button class="btn btn-primary h-10 px-4 text-sm rounded-lg gap-2" onclick="openUserModal(false)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah User
    </button>
</div>

<div class="card p-0 animate-in">
    <div class="table-container border-0">
        <table class="table table-fixed">
            <colgroup>
                <col>
                <col style="width:12rem">
                <col style="width:8rem">
                <col style="width:8rem">
                <col style="width:5rem">
            </colgroup>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($userList) === 0): ?>
                <tr><td colspan="5" class="text-center text-muted" style="padding:2.5rem 1rem;">Belum ada data pengguna</td></tr>
                <?php endif; ?>
                <?php foreach ($userList as $u): ?>
                <tr>
                    <td class="font-medium text-main"><?= escape($u['nama']) ?></td>
                    <td class="font-mono text-sm"><?= escape($u['username']) ?></td>
                    <td><span class="badge badge-info"><?= escape($u['role']) ?></span></td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span class="badge badge-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge badge-error">Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <div class="dot-menu">
                            <button class="dot-menu-trigger" onclick="toggleDotMenu(this, 'menuUser<?= $u['id'] ?>')" aria-label="Aksi">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                            </button>
                            <div class="dot-menu-items" id="menuUser<?= $u['id'] ?>">
                                <button class="dot-menu-item" style="color:var(--color-warning);" onclick='openUserModal(<?= jsonForHtml(['id'=>$u['id'],'username'=>$u['username'],'nama'=>$u['nama'],'role'=>$u['role'],'is_active'=>$u['is_active']]) ?>); closeAllDotMenus();'>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit
                                </button>
                                <button type="button" class="dot-menu-item text-error" onclick='openDeleteUserModal(<?= jsonForHtml($u['id']) ?>, <?= jsonForHtml($u['username']) ?>); closeAllDotMenus();'>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="modalUser">
    <div class="modal-content">
        <form method="POST">
            <?= csrfField() ?>
            <div class="modal-header">
                <h5 id="modalTitle">Tambah User</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalUser')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add" id="formAction">
                <input type="hidden" name="id" id="formId">
                <div class="form-row">
                    <div>
                        <label class="label">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" class="input" name="nama" id="formNama" required>
                    </div>
                    <div>
                        <label class="label">Username <span class="required">*</span></label>
                        <input type="text" class="input" name="username" id="formUsername" required minlength="5" pattern="[a-zA-Z0-9_]+" title="Username minimal 5 karakter alfanumerik tanpa spasi">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="label">Password <span class="required" id="pwdRequired">*</span>
                            <small style="color:var(--color-text-muted);font-weight:400;" id="pwdHelp"></small>
                        </label>
                        <input type="password" class="input" name="password" id="formPassword" minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label class="label">Role <span class="required">*</span></label>
                        <select class="input" name="role" id="formRole" required>
                            <option value="GURU">Guru</option>
                            <option value="ADMIN">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" id="formActive" checked>
                        <span class="form-check-label">Akun Aktif</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalUser')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalDeleteUser">
    <div class="modal-content">
        <form method="POST">
            <?= csrfField() ?>
            <div class="modal-header">
                <h5>Hapus Pengguna</h5>
                <button type="button" class="modal-close" onclick="closeModal('modalDeleteUser')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteUserId">
                <p>Yakin ingin menghapus pengguna <strong id="deleteUserName"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalDeleteUser')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
function openDeleteUserModal(id, username) {
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserName').innerText = username;
    document.getElementById('modalDeleteUser').classList.add('show');
}
function openUserModal(data) {
    var modal = document.getElementById('modalUser');
    document.getElementById('modalTitle').innerText = data ? 'Edit User' : 'Tambah User';
    document.getElementById('formAction').value = data ? 'edit' : 'add';
    document.getElementById('formId').value = data ? data.id : '';
    document.getElementById('formNama').value = data ? data.nama : '';
    document.getElementById('formUsername').value = data ? data.username : '';
    document.getElementById('formRole').value = data ? data.role : 'GURU';
    document.getElementById('formActive').checked = data ? data.is_active == 1 : true;
    if (data) {
        document.getElementById('formPassword').required = false;
        document.getElementById('pwdHelp').innerText = '(kosongkan jika tidak diubah)';
        document.getElementById('pwdRequired').style.display = 'none';
    } else {
        document.getElementById('formPassword').required = true;
        document.getElementById('pwdHelp').innerText = '';
        document.getElementById('pwdRequired').style.display = 'inline';
    }
    modal.classList.add('show');
}
window.closeModal = function(id) {
    document.getElementById(id).classList.remove('show');
};
</script>

<?php include '../includes/footer.php'; ?>
