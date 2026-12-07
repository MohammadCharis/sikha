<?php

namespace App\Libraries;

use DateTime;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PresensiXlsx
{
    private const FONT = 'Times New Roman';

    // Warna header tabel (hijau). Ganti kode hex ini jika ingin hijau lain.
    private const HEADER_BG = '15803D';

    // Tinggi baris data: 1,15 x tinggi bawaan font 12 pt (15,75 pt) = sekitar 18 pt
    private const ROW_HEIGHT = 18;

    // Kolom terakhir tabel (A=No ... I=Keterangan)
    private const LAST_COL = 'I';

    // Teks judul mulai dari kolom B, digeser ke kanan dengan indent agar rapat di samping logo.
    // Kalau terlalu jauh dari logo kurangi angkanya, kalau menabrak logo tambah angkanya.
    private const TITLE_START  = 'B';
    private const TITLE_INDENT = 5;

    // Logo (file di folder public). Tinggi dalam piksel; blok judul (baris 1-3) setinggi sekitar 93 px.
    private const LOGO_FILE   = 'assets/logo_sdi.png';
    private const LOGO_HEIGHT = 84;
    private const STATUS      = [
        'HADIR'     => ['DCFCE7', '166534'],
        'TERLAMBAT' => ['FEF3C7', '92400E'],
        'IZIN'      => ['DBEAFE', '1E40AF'],
        'SAKIT'     => ['EDE9FE', '5B21B6'],
        'ALFA'      => ['FEE2E2', '991B1B'],
    ];

    public static function build(array $rows, string $nameKey, string $title, string $periode, string $kelasLabel): string
    {
        $L = self::LAST_COL;

        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet();
        $ws->setTitle('Laporan');
        $ws->setShowGridlines(false);
        $ss->getDefaultStyle()->getFont()->setName(self::FONT)->setSize(12);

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

        // ===== Judul (baris 1-3), rata kiri, rapat di samping logo =====
        $ws->setCellValueExplicit(self::TITLE_START . '1', mb_strtoupper($title), DataType::TYPE_STRING);
        $ws->setCellValueExplicit(self::TITLE_START . '2', "Kelas: {$kelasLabel}  |  Periode: {$periode}  |  Total data: " . count($rows), DataType::TYPE_STRING);
        $ws->setCellValueExplicit(self::TITLE_START . '3', implode('  |  ', $rekap), DataType::TYPE_STRING);
        $ws->mergeCells(self::TITLE_START . "1:{$L}1");
        $ws->mergeCells(self::TITLE_START . "2:{$L}2");
        $ws->mergeCells(self::TITLE_START . "3:{$L}3");

        $ws->getStyle(self::TITLE_START . "1:{$L}3")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setIndent(self::TITLE_INDENT);
        $ws->getStyle(self::TITLE_START . '1')->getFont()->setName(self::FONT)->setBold(true)->setSize(16)->getColor()->setRGB('000000');
        $ws->getStyle(self::TITLE_START . '2')->getFont()->setName(self::FONT)->setSize(12)->getColor()->setRGB('000000');
        $ws->getStyle(self::TITLE_START . '3')->getFont()->setName(self::FONT)->setSize(11)->getColor()->setRGB('404040');

        $ws->getRowDimension(1)->setRowHeight(30);
        $ws->getRowDimension(2)->setRowHeight(20);
        $ws->getRowDimension(3)->setRowHeight(20);

        // Garis tebal di bawah blok judul
        $ws->getStyle("A3:{$L}3")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('000000');

        // ===== Header tabel (baris 5), hijau + rata tengah =====
        $hr      = 5;
        $headers = ['No', 'Tanggal', 'NIS', 'Nama', 'Kelas', 'Status', 'Jam Datang', 'Jam Pulang', 'Keterangan'];

        foreach ($headers as $i => $h) {
            $ws->setCellValueExplicit([$i + 1, $hr], $h, DataType::TYPE_STRING);
        }
        $ws->getStyle("A{$hr}:{$L}$hr")->applyFromArray([
            'font'      => ['name' => self::FONT, 'bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_BG]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $ws->getRowDimension($hr)->setRowHeight(26);

        // ===== Isi data =====
        $row = $hr + 1;

        foreach ($rows as $i => $r) {
            // A: No urut
            $ws->setCellValueExplicit("A{$row}", $i + 1, DataType::TYPE_NUMERIC);

            // B: Tanggal
            if (! empty($r['tanggal'])) {
                $ws->setCellValue("B{$row}", Date::PHPToExcel(new DateTime((string) $r['tanggal'])));
                $ws->getStyle("B{$row}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            }
            $keterangan = (string) ($r['keterangan'] ?? '');

            // TYPE_STRING: nilai berawalan = + - @ tetap teks (aman dari formula injection)
            $ws->setCellValueExplicit("C{$row}", (string) $r['nis'], DataType::TYPE_STRING);
            $ws->setCellValueExplicit("D{$row}", (string) $r[$nameKey], DataType::TYPE_STRING);
            $ws->setCellValueExplicit("E{$row}", (string) $r['nama_kelas'], DataType::TYPE_STRING);
            $ws->setCellValueExplicit("F{$row}", (string) $r['status'], DataType::TYPE_STRING);
            $ws->setCellValueExplicit("G{$row}", $r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '', DataType::TYPE_STRING);
            $ws->setCellValueExplicit("H{$row}", $r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '', DataType::TYPE_STRING);
            $ws->setCellValueExplicit("I{$row}", $keterangan, DataType::TYPE_STRING);

            // Jarak baris 1,15. Keterangan panjang dibiarkan auto-tinggi agar tidak terpotong.
            if (mb_strlen($keterangan) <= 45) {
                $ws->getRowDimension($row)->setRowHeight(self::ROW_HEIGHT);
            }

            // Baris selang-seling abu-abu muda
            if ($i % 2 === 1) {
                $ws->getStyle("A{$row}:{$L}$row")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
            }

            // Warna status
            [$bg, $fg] = self::STATUS[$r['status']] ?? ['F1F5F9', '334155'];
            $ws->getStyle("F{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $fg]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            ]);
            $row++;
        }
        $last = max($hr, $row - 1);

        // Garis tabel hitam
        $ws->getStyle("A{$hr}:{$L}$last")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('000000');

        if ($last > $hr) {
            $first = $hr + 1;
            $ws->getStyle("A{$first}:{$L}$last")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            // Rata tengah: No, Tanggal, NIS, Kelas, Status, Jam Datang, Jam Pulang
            foreach (['A', 'B', 'C', 'E', 'F', 'G', 'H'] as $c) {
                $ws->getStyle("{$c}{$first}:{$c}{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $ws->getStyle("I{$first}:I{$last}")->getAlignment()->setWrapText(true);
        }

        // Lebar kolom
        $widths = ['A' => 6, 'B' => 14, 'C' => 17, 'D' => 34, 'E' => 15, 'F' => 15, 'G' => 14, 'H' => 14, 'I' => 42];

        foreach ($widths as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }

        // ===== Logo di sisi kiri blok judul =====
        $logoPath = FCPATH . self::LOGO_FILE;
        if (is_file($logoPath)) {
            $logo = new Drawing();
            $logo->setName('Logo');
            $logo->setPath($logoPath);
            $logo->setHeight(self::LOGO_HEIGHT);   // lebar ikut proporsional
            $logo->setCoordinates('A1');           // pojok kiri atas
            $logo->setOffsetX(8);
            $logo->setOffsetY(4);
            $logo->setWorksheet($ws);
        }

        // Pengaturan cetak
        $ws->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $ws->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($hr, $hr);

        ob_start();
        (new Xlsx($ss))->save('php://output');
        $data = (string) ob_get_clean();
        $ss->disconnectWorksheets();

        return $data;
    }
}
