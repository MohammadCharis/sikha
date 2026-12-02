<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        $session = session();
        if ($session->has('user_id')) {
            $role = $session->get('role');
            if ($role === 'ADMIN') {
                return redirect()->to('/admin/dashboard.php');
            }
            if ($role === 'GURU') {
                return redirect()->to('/guru/dashboard.php');
            }
        }
        return redirect()->to('/login.php');
    }
}
