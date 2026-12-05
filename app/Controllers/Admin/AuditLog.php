<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class AuditLog extends BaseController
{
    public function index()
    {
        $pdo = pdo_conn();
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;
        $total = (int) $pdo->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
        $logs = $pdo->query("SELECT a.*, u.nama FROM audit_log a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT $limit OFFSET $offset")->fetchAll();
        $totalPages = (int) ceil($total / $limit);

        return view('admin/audit_log', [
            'title'      => 'Audit Log - Sikha',
            'pageTitle'  => 'Audit Log',
            'total'      => $total,
            'logs'       => $logs,
            'page'       => $page,
            'totalPages' => $totalPages,
        ]);
    }
}