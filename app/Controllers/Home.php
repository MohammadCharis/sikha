<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        $session = session();
        if ($session->get('user_id')) {
            return redirect()->to(dashboard_url_for_role((string) $session->get('role')));
        }

        return redirect()->to(site_url('login'));
    }
}
