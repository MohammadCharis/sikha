<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('user_id')) {
            return redirect()->to(site_url('login'));
        }

        $db = db_connect();
        $user = $db->table('users')
            ->select('username, nama, role, is_active')
            ->where('id', $session->get('user_id'))
            ->get()->getRowArray();

        if (! $user || (int) $user['is_active'] !== 1 || ! in_array($user['role'], ['ADMIN', 'GURU'], true)) {
            $session->destroy();
            return redirect()->to(site_url('login'));
        }

        $session->set([
            'username' => $user['username'],
            'nama'     => $user['nama'],
            'role'     => $user['role'],
        ]);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
