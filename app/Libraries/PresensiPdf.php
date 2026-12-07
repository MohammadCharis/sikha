<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

class PresensiPdf
{
    private const HEADER_BG = '#15803D';
    private const STATUS    = [
        'HADIR'     => ['#DCFCE7', '#166534'],
        'TERLAMBAT' => ['#FEF3C7', '#92400E'],
        'IZIN'      => ['#DBEAFE', '#1E40AF'],
        'SAKIT'     => ['#EDE9FE', '#5B21B6'],
        'ALFA'      => ['#FEE2E2', '#991B1B'],
    ];

    public static function build(array $rows, string $nameKey, string $title, string $periode, string $kelasLabel, ?string $logoPath = null): string
    {
        $h = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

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

        // Logo (disisipkan sebagai data URI, tidak perlu akses remote)
        $logoHtml = '';
        if ($logoPath !== null && is_file($logoPath)) {
            $ext      = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            $mime     = in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
            $logoHtml = '<img src="data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath)) . '" style="height:62px;">';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>';
        $html .= '@page { margin: 28px 36px 44px 36px; }';
        $html .= "body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; }";
        $html .= '.head { border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 12px; }';
        $html .= '.head table { width: 100%; border-collapse: collapse; }';
        $html .= '.head td { vertical-align: middle; padding: 0; }';
        $html .= '.head .logo { width: 78px; }';
        $html .= '.t1 { font-size: 16pt; font-weight: bold; margin: 0 0 3px 0; }';
        $html .= '.t2 { font-size: 11pt; margin: 0 0 2px 0; }';
        $html .= '.t3 { font-size: 10pt; color: #404040; margin: 0; }';
        $html .= 'table.data { width: 100%; border-collapse: collapse; }';
        $html .= 'table.data thead { display: table-header-group; }';
        $html .= 'table.data tr { page-break-inside: avoid; }';
        $html .= 'table.data th { background: ' . self::HEADER_BG . '; color: #fff; border: 1px solid #000; padding: 6px 4px; font-size: 11pt; text-align: center; }';
        $html .= 'table.data td { border: 1px solid #000; padding: 4px 5px; font-size: 10.5pt; line-height: 1.15; }';
        $html .= 'table.data tr.alt td { background: #F2F2F2; }';
        $html .= '.c { text-align: center; }';
        $html .= '.footer { position: fixed; bottom: -26px; left: 0; right: 0; text-align: center; font-size: 9pt; color: #404040; }';
        $html .= '.pagenum:before { content: counter(page); }';
        $html .= '</style></head><body>';

        $html .= '<div class="footer">Halaman <span class="pagenum"></span></div>';

        // Judul + logo di kiri, teks rata kiri
        $html .= '<div class="head"><table><tr>';
        if ($logoHtml !== '') {
            $html .= '<td class="logo">' . $logoHtml . '</td>';
        }
        $html .= '<td>';
        $html .= '<p class="t1">' . $h(mb_strtoupper($title)) . '</p>';
        $html .= '<p class="t2">Kelas: ' . $h($kelasLabel) . ' &nbsp;|&nbsp; Periode: ' . $h($periode) . ' &nbsp;|&nbsp; Total data: ' . count($rows) . '</p>';
        $html .= '<p class="t3">' . $h(implode('  |  ', $rekap)) . '</p>';
        $html .= '</td></tr></table></div>';

        // Tabel data
        $html .= '<table class="data"><thead><tr>';
        $widths = ['No' => '5%', 'Tanggal' => '10%', 'NIS' => '11%', 'Nama' => '22%', 'Kelas' => '9%', 'Status' => '10%', 'Jam Datang' => '9%', 'Jam Pulang' => '9%', 'Keterangan' => '15%'];

        foreach ($widths as $label => $w) {
            $html .= '<th style="width:' . $w . ';">' . $label . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        if (! $rows) {
            $html .= '<tr><td colspan="9" class="c">Tidak ada data presensi pada periode ini.</td></tr>';
        }

        foreach ($rows as $i => $r) {
            $status      = (string) $r['status'];
            [$sbg, $sfg] = self::STATUS[$status] ?? ['#F1F5F9', '#334155'];

            $tanggal = ! empty($r['tanggal']) ? date('d/m/Y', strtotime($r['tanggal'])) : '';
            $datang  = $r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '';
            $pulang  = $r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '';

            $html .= '<tr' . ($i % 2 === 1 ? ' class="alt"' : '') . '>'
                . '<td class="c">' . ($i + 1) . '</td>'
                . '<td class="c">' . $h($tanggal) . '</td>'
                . '<td class="c">' . $h($r['nis']) . '</td>'
                . '<td>' . $h($r[$nameKey]) . '</td>'
                . '<td class="c">' . $h($r['nama_kelas']) . '</td>'
                . '<td class="c" style="background:' . $sbg . ';color:' . $sfg . ';font-weight:bold;">' . $h($status) . '</td>'
                . '<td class="c">' . $h($datang) . '</td>'
                . '<td class="c">' . $h($pulang) . '</td>'
                . '<td>' . $h($r['keterangan'] ?? '') . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        $options = new Options();
        $options->setDefaultFont('Times');
        $options->setIsRemoteEnabled(false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
