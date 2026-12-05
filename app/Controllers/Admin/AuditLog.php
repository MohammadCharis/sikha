<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class AuditLog extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $total = (int) $db->table('audit_log')->countAllResults();
        $logs = $db->table('audit_log a')
            ->select('a.*, u.nama')
            ->join('users u', 'a.user_id = u.id', 'left')
            ->orderBy('a.created_at', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        return view('admin/audit_log', [
            'title'      => 'Audit Log - Sikha',
            'pageTitle'  => 'Audit Log',
            'total'      => $total,
            'logs'       => $logs,
            'page'       => $page,
            'totalPages' => (int) ceil($total / $limit),
        ]);
    }
}