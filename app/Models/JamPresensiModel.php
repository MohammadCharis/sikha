<?php

namespace App\Models;

class JamPresensiModel extends BaseUuidModel
{
    protected $table           = 'jam_presensi';
    protected $primaryKey      = 'id';
    protected $allowedFields   = ['jam_masuk', 'toleransi_menit', 'jam_pulang', 'is_active'];
    protected $validationRules = [
        'jam_masuk'       => 'required',
        'toleransi_menit' => 'required|integer|between[0,1440]',
        'jam_pulang'      => 'permit_empty',
    ];
    protected $validationMessages = [
        'jam_masuk'       => ['required' => 'Jam masuk wajib diisi.'],
        'toleransi_menit' => [
            'required' => 'Toleransi menit wajib diisi.',
            'integer'  => 'Toleransi harus berupa angka.',
            'between'  => 'Toleransi antara 0 dan 1440 menit.',
        ],
    ];

    public function listAll(): array
    {
        return $this->orderBy('jam_masuk', 'ASC')->findAll();
    }

    public function active(): ?array
    {
        return $this->where('is_active', 1)->first();
    }
}
