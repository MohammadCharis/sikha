<?php

namespace App\Models;

class SiswaModel extends BaseUuidModel
{
    protected $table = 'siswa';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nis','nama','kelas_id','qr_code','jenis_kelamin','tempat_lahir','tanggal_lahir','alamat','is_active'];

    public function nisExists(string $nis, ?string $excludeId = null): bool
    {
        $builder = $this->builder()->select('id')->where('nis', $nis);
        if ($excludeId) $builder->where('id !=', $excludeId);
        return $builder->get(1)->getRowArray() !== null;
    }

    public function countActive(): int
    {
        return $this->where('is_active', 1)->countAllResults();
    }

    public function countActiveByKelas(string $kelasId): int
    {
        return $this->where('kelas_id', $kelasId)->where('is_active', 1)->countAllResults();
    }

    public function findActiveByNis(string $nis): ?array
    {
        return $this->select('siswa.*, kelas.nama as nama_kelas')
            ->join('kelas', 'kelas.id = siswa.kelas_id')
            ->where('siswa.nis', $nis)
            ->where('siswa.is_active', 1)
            ->first();
    }

    public function findActiveByQr(string $qrCode): ?array
    {
        return $this->select('siswa.id, siswa.nama, siswa.nis, siswa.jenis_kelamin, siswa.kelas_id, kelas.nama AS nama_kelas, kelas.wali_kelas_id')
            ->join('kelas', 'kelas.id = siswa.kelas_id')
            ->where('siswa.qr_code', $qrCode)
            ->where('siswa.is_active', 1)
            ->first();
    }

    public function listForAdmin(?string $kelasId, string $search, int $limit, int $offset): array
    {
        $b = $this->select('siswa.*, kelas.nama as nama_kelas')
            ->join('kelas', 'kelas.id = siswa.kelas_id');
        if ($kelasId) $b->where('siswa.kelas_id', $kelasId);
        if ($search !== '') $b->groupStart()->like('siswa.nama', $search)->orLike('siswa.nis', $search)->groupEnd();
        return $b->orderBy('kelas.nama', 'ASC')->orderBy('siswa.nama', 'ASC')->findAll($limit, $offset);
    }

    public function countForAdmin(?string $kelasId, string $search): int
    {
        $b = $this->builder();
        if ($kelasId) $b->where('kelas_id', $kelasId);
        if ($search !== '') $b->groupStart()->like('nama', $search)->orLike('nis', $search)->groupEnd();
        return (int) $b->countAllResults();
    }

    public function listForKelas(string $kelasId): array
    {
        return $this->select('siswa.id, siswa.nama, siswa.nis')
            ->where('kelas_id', $kelasId)
            ->where('is_active', 1)
            ->orderBy('nama', 'ASC')
            ->findAll();
    }

    public function listForQr(string $kelasId): array
    {
        return $this->select('siswa.*, kelas.nama as nama_kelas')
            ->join('kelas', 'kelas.id = siswa.kelas_id')
            ->where('siswa.kelas_id', $kelasId)
            ->where('siswa.is_active', 1)
            ->orderBy('siswa.nama', 'ASC')
            ->findAll();
    }
}