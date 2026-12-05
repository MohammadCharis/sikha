<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>
<div class="page-header">
    <div>
        <h1 class="page-title">Profil</h1>
        <p class="page-desc">Informasi akun dan pengaturan password</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-md-5">
        <div class="card">
            <div class="card-body" style="text-align:center;padding:2rem;">
                <div style="width:4rem;height:4rem;border-radius:9999px;background:var(--color-primary-100);color:var(--color-primary);display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;margin:0 auto 1rem;">
                    <?= strtoupper(substr((string) (session()->get('nama') ?? 'U'), 0, 1)) ?>
                </div>
                <h5 class="font-bold" style="margin-bottom:0.25rem;"><?= e(session()->get('nama') ?? 'User') ?></h5>
                <p class="text-muted text-sm">@<?= e(session()->get('username') ?? '') ?></p>
                <span class="badge badge-<?= session()->get('role') === 'ADMIN' ? 'error' : 'info' ?>" style="margin-top:0.5rem;display:inline-flex;"><?= e(session()->get('role')) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-7">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Ganti Password</h5>
            </div>
            <div class="card-body">
                <?php if (! empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <?php if (! empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                <form method="POST" action="<?= site_url('profil') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Password Lama</label>
                        <input type="password" class="input" name="password_lama" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" class="input" name="password_baru" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" class="input" name="password_konfirmasi" required minlength="8" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
