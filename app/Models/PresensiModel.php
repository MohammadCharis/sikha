<?php

namespace App\Models;

class PresensiModel extends BaseUuidModel
{
    protected $table           = 'presensi';
    protected $primaryKey      = 'id';
    protected $allowedFields   = ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'tanggal', 'status', 'metode', 'jam_datang', 'jam_pulang', 'keterangan'];
    protected $validationRules = [
        'siswa_id'        => 'required',
        'kelas_id'        => 'required',
        'tahun_ajaran_id' => 'permit_empty',
        'tanggal'         => 'required|valid_date',
        'status'          => 'required|in_list[HADIR,TERLAMBAT,IZIN,SAKIT,ALFA]',
        'metode'          => 'required',
    ];
    protected $validationMessages = [
        'siswa_id' => ['required' => 'Siswa wajib dipilih.'],
        'kelas_id' => ['required' => 'Kelas wajib dipilih.'],
        'tanggal'  => [
            'required'   => 'Tanggal wajib diisi.',
            'valid_date' => 'Tanggal tidak valid.',
        ],
        'status' => [
            'required' => 'Status wajib dipilih.',
            'in_list'  => 'Status tidak valid.',
        ],
        'metode' => ['required' => 'Metode presensi wajib diisi.'],
    ];

    public function listForDate(string $date, ?string $kelasId = null): array
    {
        $b = $this->select('presensi.*, siswa.nama, siswa.nis, siswa.jenis_kelamin, kelas.nama as nama_kelas')
            ->join('siswa', 'siswa.id = presensi.siswa_id')
            ->join('kelas', 'kelas.id = siswa.kelas_id')
            ->where('presensi.tanggal', $date);
        if ($kelasId) {
            $b->where('siswa.kelas_id', $kelasId);
        }

        return $b->orderBy('presensi.created_at', 'DESC')->findAll();
    }

    public function findBySiswaTanggal(string $siswaId, string $tanggal): ?array
    {
        return $this->where('siswa_id', $siswaId)->where('tanggal', $tanggal)->first();
    }

    public function hasForSiswa(string $siswaId): bool
    {
        return $this->builder()->select('id')->where('siswa_id', $siswaId)->get(1)->getRowArray() !== null;
    }

    public function deleteBySiswa(string $siswaId): void
    {
        $this->where('siswa_id', $siswaId)->delete();
    }

    public function countForTahunAjaran(string $tahunAjaranId): int
    {
        return $this->where('tahun_ajaran_id', $tahunAjaranId)->countAllResults();
    }

    public function countHadirTanggal(string $tanggal): int
    {
        return $this->join('siswa', 'siswa.id = presensi.siswa_id')
            ->where('siswa.is_active', 1)
            ->where('presensi.tanggal', $tanggal)
            ->whereIn('presensi.status', ['HADIR', 'TERLAMBAT'])
            ->countAllResults();
    }

    public function countHadirKelasTanggal(string $kelasId, string $tanggal): int
    {
        return $this->join('siswa', 'siswa.id = presensi.siswa_id')
            ->where('siswa.is_active', 1)
            ->where('siswa.kelas_id', $kelasId)
            ->where('presensi.tanggal', $tanggal)
            ->countAllResults();
    }

    public function reportRows(string $startDate, string $endDate, ?string $kelasId, string $status, ?int $limit = null): array
    {
        $b = $this->db->table('presensi p')
            ->select('p.*, s.nama, s.nis, k.nama as nama_kelas')
            ->join('siswa s', 'p.siswa_id = s.id')
            ->join('kelas k', 's.kelas_id = k.id')
            ->where('s.is_active', 1)
            ->where('p.tanggal >=', $startDate)
            ->where('p.tanggal <=', $endDate);
        if ($kelasId) {
            $b->where('s.kelas_id', $kelasId);
        }
        if ($status !== '') {
            $b->where('p.status', $status);
        }
        $b->orderBy('p.tanggal', 'DESC')->orderBy('s.nama', 'ASC');
        if ($limit !== null) {
            $b->limit($limit);
        }

        return $b->get()->getResultArray();
    }

    public function reportRowsForKelas(string $kelasId, string $startDate, string $endDate): array
    {
        return $this->db->table('presensi p')
            ->select('p.*, s.nama as nama_siswa, s.nis, k.nama as nama_kelas')
            ->join('siswa s', 'p.siswa_id = s.id')
            ->join('kelas k', 's.kelas_id = k.id')
            ->where('s.is_active', 1)
            ->where('s.kelas_id', $kelasId)
            ->where('p.tanggal >=', $startDate)
            ->where('p.tanggal <=', $endDate)
            ->orderBy('p.tanggal', 'DESC')->orderBy('s.nama', 'ASC')
            ->get()->getResultArray();
    }

    public function weeklyTrend(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT YEARWEEK(p.tanggal, 1) AS week_key, COUNT(*) AS total, SUM(p.status IN ('HADIR', 'TERLAMBAT')) AS hadir
             FROM presensi p
             JOIN siswa s ON s.id = p.siswa_id
             WHERE s.is_active = 1 AND p.tanggal BETWEEN ? AND ?
             GROUP BY YEARWEEK(p.tanggal, 1)",
            [$start, $end],
        )->getResultArray();
    }

    public function methodDistribution(): array
    {
        return $this->db->query(
            "SELECT p.metode, COUNT(*) as count
             FROM presensi p
             JOIN siswa s ON s.id = p.siswa_id
             WHERE s.is_active = 1 AND p.metode IS NOT NULL
             GROUP BY p.metode"
        )->getResultArray();
    }

    public function genderDistribution(): array
    {
        return $this->db->query('SELECT jenis_kelamin, COUNT(*) as count FROM siswa WHERE is_active = 1 GROUP BY jenis_kelamin')->getResultArray();
    }
}
