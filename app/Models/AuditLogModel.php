<?php

namespace App\Models;

class AuditLogModel extends BaseUuidModel
{
    protected $table           = 'audit_log';
    protected $primaryKey      = 'id';
    protected $allowedFields   = ['user_id', 'aksi', 'deskripsi', 'detail', 'ip', 'user_agent'];
    protected $useTimestamps   = false;
    protected $validationRules = [
        'aksi'      => 'required|max_length[100]',
        'deskripsi' => 'permit_empty|max_length[255]',
    ];
    protected $validationMessages = [
        'aksi' => [
            'required'   => 'Aksi wajib diisi.',
            'max_length' => 'Aksi maksimal 100 karakter.',
        ],
    ];

    public function log(string $aksi, ?string $deskripsi = null, ?array $detail = null): void
    {
        $this->insert([
            'user_id'    => session()->get('user_id'),
            'aksi'       => $aksi,
            'deskripsi'  => $deskripsi,
            'detail'     => $detail === null ? null : json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip'         => service('request')->getIPAddress(),
            'user_agent' => (string) service('request')->getUserAgent(),
        ]);
    }

    public function recent(int $limit, int $offset): array
    {
        return $this->select('audit_log.*, users.nama')
            ->join('users', 'users.id = audit_log.user_id', 'left')
            ->orderBy('audit_log.created_at', 'DESC')
            ->findAll($limit, $offset);
    }
}
