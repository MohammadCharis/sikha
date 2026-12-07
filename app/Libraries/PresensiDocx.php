<?php

namespace App\Libraries;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Table as TableStyle;

class PresensiDocx
{
    private const FONT      = 'Times New Roman';
    private const HEADER_BG = '15803D';
    private const STATUS    = [
        'HADIR'     => ['DCFCE7', '166534'],
        'TERLAMBAT' => ['FEF3C7', '92400E'],
        'IZIN'      => ['DBEAFE', '1E40AF'],
        'SAKIT'     => ['EDE9FE', '5B21B6'],
        'ALFA'      => ['FEE2E2', '991B1B'],
    ];

    public static function build(array $rows, string $nameKey, string $title, string $periode, string $kelasLabel, ?string $logoPath = null): string
    {
        // Karakter khusus seperti & dan < otomatis di-escape agar file tidak rusak
        Settings::setOutputEscapingEnabled(true);

        $word = new PhpWord();
        $word->setDefaultFontName(self::FONT);
        $word->setDefaultFontSize(11);
        // Jarak baris 1,15 tanpa spasi tambahan antar paragraf
        $word->setDefaultParagraphStyle(['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);

        $section = $word->addSection([
            'orientation'  => 'landscape',
            'marginTop'    => 567,
            'marginBottom' => 567,
            'marginLeft'   => 720,
            'marginRight'  => 720,
        ]);

        // Rekap jumlah per status
        $count = array_fill_keys(array_keys(self::STATUS), 0);

        foreach ($rows as $r) {
            if (isset($count[$r['status']])) {
                $count[$r['status']]++;
            }
        }
        $rekap = [];

        foreach ($count as $k => $v) {
            $rekap[] = ucfirst(strtolower($k)) . ': ' . $v;
        }

        // ===== Judul: logo di kiri, teks rata kiri di sampingnya, garis tebal di bawah =====
        $line = ['valign' => 'center', 'borderBottomSize' => 18, 'borderBottomColor' => '000000'];
        $head = $section->addTable(['cellMargin' => 40]);
        $head->addRow();
        $logoCell = $head->addCell(1500, $line);
        if ($logoPath !== null && is_file($logoPath)) {
            $logoCell->addImage($logoPath, ['height' => 52, 'alignment' => Jc::LEFT]);
        }
        $textCell = $head->addCell(13898, $line);
        $textCell->addText(mb_strtoupper($title), ['bold' => true, 'size' => 16], ['alignment' => Jc::LEFT]);
        $textCell->addText("Kelas: {$kelasLabel}  |  Periode: {$periode}  |  Total data: " . count($rows), ['size' => 11]);
        $textCell->addText(implode('  |  ', $rekap), ['size' => 10, 'color' => '404040']);

        $section->addText('', ['size' => 6]);

        // ===== Tabel data =====
        $cols = [
            ['No', 600],
            ['Tanggal', 1300],
            ['NIS', 1500],
            ['Nama', 3300],
            ['Kelas', 1200],
            ['Status', 1400],
            ['Jam Datang', 1200],
            ['Jam Pulang', 1200],
            ['Keterangan', 3698],
        ];

        $table = $section->addTable([
            'borderSize'  => 6,
            'borderColor' => '000000',
            'cellMargin'  => 60,
            'layout'      => TableStyle::LAYOUT_FIXED,
        ]);

        // Header (diulang di setiap halaman)
        $table->addRow(420, ['tblHeader' => true, 'cantSplit' => true]);

        foreach ($cols as [$label, $w]) {
            $table->addCell($w, ['bgColor' => self::HEADER_BG, 'valign' => 'center'])
                ->addText($label, ['bold' => true, 'color' => 'FFFFFF'], ['alignment' => Jc::CENTER]);
        }

        if (! $rows) {
            $table->addRow();
            $table->addCell(15398, ['gridSpan' => 9])
                ->addText('Tidak ada data presensi pada periode ini.', [], ['alignment' => Jc::CENTER]);
        }

        foreach ($rows as $i => $r) {
            $status      = (string) $r['status'];
            [$sbg, $sfg] = self::STATUS[$status] ?? ['F1F5F9', '334155'];
            $bg          = $i % 2 === 1 ? 'F2F2F2' : 'FFFFFF';

            $tanggal = ! empty($r['tanggal']) ? date('d/m/Y', strtotime($r['tanggal'])) : '';
            $datang  = $r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '';
            $pulang  = $r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '';

            $values = [
                [(string) ($i + 1), true],
                [$tanggal, true],
                [(string) $r['nis'], true],
                [(string) $r[$nameKey], false],
                [(string) $r['nama_kelas'], true],
                [$status, true],
                [$datang, true],
                [$pulang, true],
                [(string) ($r['keterangan'] ?? ''), false],
            ];

            $table->addRow(null, ['cantSplit' => true]);

            foreach ($values as $idx => [$text, $center]) {
                $cellStyle = ['bgColor' => $idx === 5 ? $sbg : $bg, 'valign' => 'center'];
                $font      = $idx === 5 ? ['bold' => true, 'color' => $sfg] : [];
                $table->addCell($cols[$idx][1], $cellStyle)
                    ->addText($text, $font, ['alignment' => $center ? Jc::CENTER : Jc::LEFT]);
            }
        }

        // Nomor halaman
        $section->addFooter()->addPreserveText('Halaman {PAGE} dari {NUMPAGES}', ['size' => 9], ['alignment' => Jc::CENTER]);

        ob_start();
        IOFactory::createWriter($word, 'Word2007')->save('php://output');

        return (string) ob_get_clean();
    }
}
