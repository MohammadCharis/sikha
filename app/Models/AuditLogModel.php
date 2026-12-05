<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table = 'audit_log';
    protected $primaryKey = 'id';
    protected $allowedFields = ['id', 'user_id', 'aksi', 'deskripsi', 'detail', 'ip', 'user_agent'];
    public $useTimestamps = false;

    public function log(string $aksi, ?string $deskripsi = null, ?array $detail = null): void
    {
        $db = $this->db;
        $db->query(
            'INSERT INTO audit_log (id, user_id, aksi, deskripsi, detail, ip, user_agent) VALUES (UUID(), ?, ?, ?, ?, ?, ?)',
            [
                session()->get('user_id'),
                $aksi,
                $deskripsi,
                $detail === null ? null : json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                service('request')->getIPAddress(),
                (string) service('request')->getUserAgent(),
            ]
        );
    }
}
