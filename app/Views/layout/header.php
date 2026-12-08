<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Sikha - Sistem Kehadiran Siswa') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/favicon.svg') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/inter-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <?php if (! empty($loadQrFont)): ?>
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <?php endif; ?>
    <link href="<?= base_url('assets/css/style.css?v=3.5') ?>" rel="stylesheet">
    <script src="<?= base_url('assets/js/script.js?v=3.7') ?>" defer></script>
</head>
<body>
    <div id="root">
    <?php $session = session();
    $loggedIn      = (bool) $session->get('user_id'); ?>
    <?php if ($loggedIn): ?>
    <div class="layout-wrapper">
        <?= $this->include('layout/sidebar') ?>
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <div class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle d-none" onclick="toggleSidebar()" aria-label="Toggle sidebar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
                    </button>
                    <h1 class="topbar-title" id="pageTitle"><?= e($pageTitle ?? 'SIKHA') ?></h1>
                </div>
                <div class="topbar-right">
                    <div class="live-clock" id="liveClock">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <div class="live-clock-text">
                            <?php $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan                          = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $now                            = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')); ?>
                            <span class="live-clock-time" id="liveTime"><?= $now->format('H:i') ?></span>
                            <span class="live-clock-date" id="liveDate"><?= $hari[(int) $now->format('w')] ?>, <?= (int) $now->format('j') ?> <?= $bulan[(int) $now->format('n') - 1] ?> <?= $now->format('Y') ?></span>
                        </div>
                    </div>

                    <div class="user-dropdown" id="userDropdown">
                        <button class="user-dropdown-trigger" onclick="toggleUserMenu(event)" aria-haspopup="true" aria-expanded="false">
                            <div class="user-dropdown-avatar">
                                <span><?= strtoupper(substr((string) ($session->get('nama') ?? 'U'), 0, 1)) ?></span>
                            </div>
                            <span class="user-dropdown-name"><?= e($session->get('nama') ?? 'User') ?></span>
                            <svg class="user-dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="user-dropdown-menu" id="userDropdownMenu">
                            <a href="<?= site_url('profil') ?>" class="user-dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Profil
                            </a>
                            <div class="user-dropdown-divider"></div>
                            <form method="POST" action="<?= site_url('logout') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="user-dropdown-item text-error" style="width:100%;border:0;background:none;cursor:pointer;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content-area custom-scrollbar">
                <?php if ($msg = session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-4" style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;padding:0.75rem 1rem;border-radius:0.5rem;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;">
                    <div style="display:flex;align-items:center;gap:0.5rem;flex:1;"><span><?= e($msg) ?></span></div>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:0;color:#991b1b;cursor:pointer;font-size:1.25rem;line-height:1;padding:0.25rem;">&times;</button>
                </div>
                <?php endif; ?>
                <?php if ($msg = session()->getFlashdata('warning')): ?>
                <div class="alert alert-warning mb-4" style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;padding:0.75rem 1rem;border-radius:0.5rem;background:#fffbeb;border:1px solid #fde68a;color:#92400e;">
                    <div style="display:flex;align-items:center;gap:0.5rem;flex:1;"><span><?= e($msg) ?></span></div>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:0;color:#92400e;cursor:pointer;font-size:1.25rem;line-height:1;padding:0.25rem;">&times;</button>
                </div>
                <?php endif; ?>
                <?php if ($msg = session()->getFlashdata('success')): ?>
                <div class="alert alert-success mb-4" style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;padding:0.75rem 1rem;border-radius:0.5rem;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;">
                    <div style="display:flex;align-items:center;gap:0.5rem;flex:1;"><span><?= e($msg) ?></span></div>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:0;color:#166534;cursor:pointer;font-size:1.25rem;line-height:1;padding:0.25rem;">&times;</button>
                </div>
                <?php endif; ?>
    <?php endif; ?>
