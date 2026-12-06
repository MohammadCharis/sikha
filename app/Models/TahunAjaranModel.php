<?php

namespace App\Models;

class TahunAjaranModel extends BaseUuidModel
{
    protected $table = 'tahun_ajaran';
    protected $primaryKey = 'id';
    protected $allowedFields = ['tahun', 'semester', 'tanggal_mulai', 'tanggal_selesai', 'is_active'];

    public function active(): ?array
    {
        return $this->where('is_active', 1)->first();
    }

    public function listAll(): array
    {
        return $this->orderBy('is_active', 'DESC')->orderBy('tahun', 'DESC')->orderBy('semester', 'ASC')->findAll();
    }

    public function existsForSemester(string $tahun, string $semester, ?string $excludeId = null): bool
    {
        $b = $this->builder()->select('id')->where('tahun', $tahun)->where('semester', $semester);
        if ($excludeId) $b->where('id !=', $excludeId);
        return $b->get(1)->getRowArray() !== null;
    }

    public function deactivateOthers(?string $exceptId = null): void
    {
        $b = $this->builder()->set('is_active', 0);
        if ($exceptId) $b->where('id !=', $exceptId);
        $b->update();
    }
}