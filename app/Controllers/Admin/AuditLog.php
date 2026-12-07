<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;

class AuditLog extends BaseController
{
    public function index()
    {
        $model  = new AuditLogModel();
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit  = 50;
        $offset = ($page - 1) * $limit;
        $total  = $model->countAllResults();

        return view('admin/audit_log', [
            'title'      => 'Audit Log - Sikha',
            'pageTitle'  => 'Audit Log',
            'total'      => $total,
            'logs'       => $model->recent($limit, $offset),
            'page'       => $page,
            'totalPages' => (int) ceil($total / $limit),
        ]);
    }
}
