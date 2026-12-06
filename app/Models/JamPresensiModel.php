<?php

namespace App\Models;

class JamPresensiModel extends BaseUuidModel
{
    protected $table = 'jam_presensi';
    protected $primaryKey = 'id';
    protected $allowedFields = ['jam_masuk', 'toleransi_menit', 'jam_pulang', 'is_active'];

    public function listAll(): array
    {
        return $this->orderBy('jam_masuk', 'ASC')->findAll();
    }

    public function active(): ?array
    {
        return $this->where('is_active', 1)->first();
    }
}