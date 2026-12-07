<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::login');
$routes->post('logout', 'Auth::logout');
$routes->get('profil', 'Profil::index', ['filter' => 'auth']);
$routes->post('profil', 'Profil::index', ['filter' => 'auth']);

$routes->group('admin', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', static fn () => redirect()->to(site_url('admin/dashboard')));
    $routes->get('dashboard', 'Admin\Dashboard::index', ['filter' => 'role:ADMIN']);
    $routes->get('users', 'Admin\Users::index', ['filter' => 'role:ADMIN']);
    $routes->post('users', 'Admin\Users::index', ['filter' => 'role:ADMIN']);
    $routes->get('siswa', 'Admin\Siswa::index', ['filter' => 'role:ADMIN']);
    $routes->post('siswa', 'Admin\Siswa::index', ['filter' => 'role:ADMIN']);
    $routes->get('kelas', 'Admin\Kelas::index', ['filter' => 'role:ADMIN']);
    $routes->post('kelas', 'Admin\Kelas::index', ['filter' => 'role:ADMIN']);
    $routes->get('tahun-ajaran', 'Admin\TahunAjaran::index', ['filter' => 'role:ADMIN']);
    $routes->post('tahun-ajaran', 'Admin\TahunAjaran::index', ['filter' => 'role:ADMIN']);
    $routes->get('jam-presensi', 'Admin\JamPresensi::index', ['filter' => 'role:ADMIN']);
    $routes->post('jam-presensi', 'Admin\JamPresensi::index', ['filter' => 'role:ADMIN']);
    $routes->get('generate-qr', 'Admin\GenerateQr::index', ['filter' => 'role:ADMIN']);
    $routes->post('generate-qr', 'Admin\GenerateQr::index', ['filter' => 'role:ADMIN']);
    $routes->get('presensi-qr', 'Admin\PresensiQr::index', ['filter' => 'role:ADMIN']);
    $routes->get('laporan', 'Admin\Laporan::index', ['filter' => 'role:ADMIN']);
    $routes->get('audit-log', 'Admin\AuditLog::index', ['filter' => 'role:ADMIN']);
});

$routes->group('guru', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', static fn () => redirect()->to(site_url('guru/dashboard')));
    $routes->get('dashboard', 'Guru\Dashboard::index', ['filter' => 'role:GURU']);
    $routes->get('presensi-qr', 'Guru\PresensiQr::index', ['filter' => 'role:GURU']);
    $routes->get('presensi-manual', 'Guru\PresensiManual::index', ['filter' => 'role:GURU']);
    $routes->post('presensi-manual', 'Guru\PresensiManual::index', ['filter' => 'role:GURU']);
    $routes->get('laporan', 'Guru\Laporan::index', ['filter' => 'role:GURU']);
});

$routes->get('siswa/qr', 'Siswa\Qr::index');
$routes->post('api/presensi', 'Api\Presensi::index');
