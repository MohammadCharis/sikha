<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('dashboard', 'Home::index');
$routes->get('login', function () {
    return redirect()->to('/login.php');
});
$routes->get('logout', function () {
    return redirect()->to('/logout.php');
});
$routes->get('profil', function () {
    return redirect()->to('/profil.php');
});
$routes->get('admin', function () {
    return redirect()->to('/admin/dashboard.php');
});
$routes->get('admin/dashboard', function () {
    return redirect()->to('/admin/dashboard.php');
});
$routes->get('guru', function () {
    return redirect()->to('/guru/dashboard.php');
});
$routes->get('guru/dashboard', function () {
    return redirect()->to('/guru/dashboard.php');
});
