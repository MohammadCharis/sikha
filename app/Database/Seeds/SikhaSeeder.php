<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SikhaSeeder extends Seeder
{
    public function run(): void
    {
        $this->db->query(<<<'SQL'
INSERT IGNORE INTO users (id, username, password, nama, role, is_active)
VALUES (
    '00000000-0000-4000-8000-000000000001',
    'admin',
    '.P6e4J1GLC4D2SgeKqMbpi.w.06DZXuqod/WodUSNdiGCM2',
    'Administrator',
    'ADMIN',
    1
)
SQL);

        $kelas = [
            'Kelas 1A', 'Kelas 1B',
            'Kelas 2A', 'Kelas 2B',
            'Kelas 3A', 'Kelas 3B',
            'Kelas 4A', 'Kelas 4B',
            'Kelas 5A', 'Kelas 5B',
            'Kelas 6A', 'Kelas 6B',
        ];
        foreach ($kelas as $nama) {
            $exists = $this->db->table('kelas')->where('nama', $nama)->countAllResults();
            if (! $exists) {
                $this->db->table('kelas')->insert([
                    'id'   => $this->uuid(),
                    'nama' => $nama,
                ]);
            }
        }

        $this->db->query(<<<'SQL'
INSERT IGNORE INTO tahun_ajaran (id, tahun, semester, tanggal_mulai, tanggal_selesai, is_active)
VALUES ('00000000-0000-4000-8000-000000000002', '2026/2027', 'GANJIL', '2026-07-01', '2026-12-31', 1)
SQL);

        $this->db->query(<<<'SQL'
INSERT IGNORE INTO jam_presensi (id, jam_masuk, toleransi_menit, jam_pulang, is_active)
VALUES ('00000000-0000-4000-8000-000000000003', '07:00:00', 15, '13:00:00', 1)
SQL);
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
