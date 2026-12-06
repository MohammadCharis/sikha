<?php

namespace App\Models;

class KelasModel extends BaseUuidModel
{
    protected $table = 'kelas';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nama', 'wali_kelas_id'];

    public function listWithWali(): array
    {
        return $this->select('kelas.*, users.nama as wali_kelas_nama, (SELECT COUNT(*) FROM siswa s WHERE s.kelas_id = kelas.id AND s.is_active = 1) as jumlah_siswa')
            ->join('users', 'users.id = kelas.wali_kelas_id', 'left')
            ->orderBy('kelas.nama', 'ASC')
            ->findAll();
    }

    public function options(): array
    {
        return $this->select('id, nama')->orderBy('nama', 'ASC')->findAll();
    }

    public function findByWali(string $userId): ?array
    {
        return $this->where('wali_kelas_id', $userId)->first();
    }

    public function nameExists(string $nama, ?string $excludeId = null): bool
    {
        $builder = $this->builder()->select('id')->where('nama', $nama);
        if ($excludeId) $builder->where('id !=', $excludeId);
        return $builder->get(1)->getRowArray() !== null;
    }

    public function waliAssignedToOther(string $waliId, ?string $excludeKelasId = null): bool
    {
        $builder = $this->builder()->select('id')->where('wali_kelas_id', $waliId);
        if ($excludeKelasId) $builder->where('id !=', $excludeKelasId);
        return $builder->get(1)->getRowArray() !== null;
    }
}