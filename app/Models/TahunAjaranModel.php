<?php

namespace App\Models;

class TahunAjaranModel extends BaseUuidModel
{
    protected $table           = 'tahun_ajaran';
    protected $primaryKey      = 'id';
    protected $allowedFields   = ['tahun', 'semester', 'tanggal_mulai', 'tanggal_selesai', 'is_active'];
    protected $validationRules = [
        'tahun'           => 'required|max_length[20]|regex_match[/^\d{4}\/\d{4}$/]',
        'semester'        => 'required|in_list[GANJIL,GENAP]',
        'tanggal_mulai'   => 'required|valid_date',
        'tanggal_selesai' => 'required|valid_date',
    ];
    protected $validationMessages = [
        'tahun' => [
            'required'    => 'Tahun ajaran wajib diisi.',
            'max_length'  => 'Tahun ajaran maksimal 20 karakter.',
            'regex_match' => 'Format tahun ajaran harus 2025/2026.',
        ],
        'semester' => [
            'required' => 'Semester wajib dipilih.',
            'in_list'  => 'Semester harus GANJIL atau GENAP.',
        ],
        'tanggal_mulai' => [
            'required'   => 'Tanggal mulai wajib diisi.',
            'valid_date' => 'Tanggal mulai tidak valid.',
        ],
        'tanggal_selesai' => [
            'required'   => 'Tanggal selesai wajib diisi.',
            'valid_date' => 'Tanggal selesai tidak valid.',
        ],
    ];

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
        if ($excludeId) {
            $b->where('id !=', $excludeId);
        }

        return $b->get(1)->getRowArray() !== null;
    }

    public function deactivateOthers(?string $exceptId = null): void
    {
        $b = $this->builder()->set('is_active', 0);
        if ($exceptId) {
            $b->where('id !=', $exceptId);
        }
        $b->update();
    }
}
