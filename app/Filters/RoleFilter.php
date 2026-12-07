<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $role    = (string) $session->get('role');
        $allowed = $arguments ?? [];

        if ($role === '' || ($allowed && ! in_array($role, $allowed, true))) {
            $target = $role === 'ADMIN' ? '/admin/dashboard' : ($role === 'GURU' ? '/guru/dashboard' : '/login');

            return redirect()->to(site_url($target));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
