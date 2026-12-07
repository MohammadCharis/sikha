<?php

function e(mixed $value): string
{
    if (! is_scalar($value) && $value !== null) {
        return '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
use App\Models\AuditLogModel;

function log_audit(string $aksi, ?string $deskripsi = null, ?array $detail = null): void
{
    (new AuditLogModel())->log($aksi, $deskripsi, $detail);
}

function current_user_id(): ?string
{
    $id = session()->get('user_id');

    return is_string($id) && $id !== '' ? $id : null;
}

function require_post(): bool
{
    return strtolower(service('request')->getMethod()) === 'post';
}

function post_str(string $key, int $maxLength = 255): string
{
    $raw = service('request')->getPost($key);
    if (! is_string($raw) && ! is_numeric($raw)) {
        return '';
    }
    $value = trim((string) $raw);

    return function_exists('mb_substr') ? mb_substr($value, 0, $maxLength) : substr($value, 0, $maxLength);
}

function get_str(string $key, int $maxLength = 255): string
{
    $raw = service('request')->getGet($key);
    if (! is_string($raw) && ! is_numeric($raw)) {
        return '';
    }
    $value = trim((string) $raw);

    return function_exists('mb_substr') ? mb_substr($value, 0, $maxLength) : substr($value, 0, $maxLength);
}

function json_for_html(mixed $value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function qr_asset_url(string $code): string
{
    $code = preg_replace('/[^a-f0-9]/i', '', $code) ?? '';
    if ($code === '') {
        return '';
    }
    $dir  = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'qr';
    $file = $dir . DIRECTORY_SEPARATOR . $code . '.png';
    if (! is_file($file)) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        require_once ROOTPATH . 'third_party/phpqrcode/qrlib.php';
        $tmp = $file . '.' . getmypid() . '.tmp';
        QRcode::png($code, $tmp, QR_ECLEVEL_H, 10, 1);
        @rename($tmp, $file);
    }

    return base_url('assets/qr/' . $code . '.png');
}

function month_name_id(int $month): string
{
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    return $months[$month] ?? '';
}

function date_indonesian(?DateTimeInterface $date = null): string
{
    $date ??= new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    return $days[(int) $date->format('w')] . ', ' . $date->format('d') . ' ' . month_name_id((int) $date->format('n')) . ' ' . $date->format('Y');
}

function is_valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

function report_period(?string $month, ?string $year): array
{
    $month = preg_match('/^(0[1-9]|1[0-2])$/', (string) $month) ? (string) $month : date('m');
    $year  = preg_match('/^20\d{2}$/', (string) $year) ? (string) $year : date('Y');
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', "{$year}-{$month}-01");

    return [$month, $year, $start->format('Y-m-d'), $start->format('Y-m-t')];
}

function dashboard_url_for_role(?string $role): string
{
    return match ($role) {
        'ADMIN' => site_url('admin/dashboard'),
        'GURU'  => site_url('guru/dashboard'),
        default => site_url('login'),
    };
}

function excel_cell(mixed $value): string
{
    $value = (string) $value;
    if (preg_match('/^[=+\-@]/', $value)) {
        $value = "'" . $value;
    }

    return e($value);
}

function presensi_excel_html(array $rows, string $nameKey, string $title, string $periode, string $kelasLabel): string
{
    $statusStyle = [
        'HADIR'     => ['#DCFCE7', '#166534'],
        'TERLAMBAT' => ['#FEF3C7', '#92400E'],
        'IZIN'      => ['#DBEAFE', '#1E40AF'],
        'SAKIT'     => ['#EDE9FE', '#5B21B6'],
        'ALFA'      => ['#FEE2E2', '#991B1B'],
    ];

    $count = array_fill_keys(array_keys($statusStyle), 0);

    foreach ($rows as $r) {
        if (isset($count[$r['status']])) {
            $count[$r['status']]++;
        }
    }
    $rekap = [];

    foreach ($count as $k => $v) {
        $rekap[] = ucfirst(strtolower($k)) . ': ' . $v;
    }

    $border = 'border:1px solid #CBD5E1;';
    $base   = "font-family:Calibri,Arial,sans-serif;font-size:11pt;vertical-align:middle;padding:4px 8px;{$border}";
    $text   = "mso-number-format:'\\@';"; // paksa format teks (NIS/jam tidak diubah Excel)

    $html = "\xEF\xBB\xBF<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\">";
    $html .= '<head><meta charset="UTF-8">';
    $html .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>'
           . '<x:Name>Laporan</x:Name><x:WorksheetOptions><x:DisplayGridlines>false</x:DisplayGridlines>'
           . '<x:FreezePanes/><x:FrozenNoSplit/><x:SplitHorizontal>5</x:SplitHorizontal><x:TopRowBottomPane>5</x:TopRowBottomPane>'
           . '</x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
    $html .= '</head><body><table style="border-collapse:collapse;">';
    $html .= '<col width="90"><col width="110"><col width="220"><col width="100"><col width="100"><col width="90"><col width="90"><col width="260">';

    $html .= '<tr><td colspan="8" style="font-family:Calibri,Arial;font-size:16pt;font-weight:bold;color:#1E293B;height:30px;">' . e($title) . '</td></tr>';
    $html .= '<tr><td colspan="8" style="font-family:Calibri,Arial;font-size:10pt;color:#64748B;">Kelas: ' . e($kelasLabel) . ' | Periode: ' . e($periode) . ' | Total data: ' . count($rows) . '</td></tr>';
    $html .= '<tr><td colspan="8" style="font-family:Calibri,Arial;font-size:10pt;color:#64748B;">' . e(implode(' | ', $rekap)) . '</td></tr>';
    $html .= '<tr><td colspan="8" style="height:8px;"></td></tr>';

    $html .= '<tr>';

    foreach (['Tanggal', 'NIS', 'Nama', 'Kelas', 'Status', 'Jam Datang', 'Jam Pulang', 'Keterangan'] as $h) {
        $html .= '<th style="background:#4F46E5;color:#FFFFFF;font-family:Calibri,Arial;font-size:11pt;height:28px;text-align:center;' . $border . '">' . $h . '</th>';
    }
    $html .= '</tr>';

    foreach ($rows as $i => $r) {
        $bg          = $i % 2 === 0 ? '#FFFFFF' : '#F8FAFC';
        $status      = (string) $r['status'];
        [$sbg, $sfg] = $statusStyle[$status] ?? ['#F1F5F9', '#334155'];

        $tanggal = $r['tanggal'] ? date('d/m/Y', strtotime($r['tanggal'])) : '';
        $datang  = $r['jam_datang'] ? date('H:i', strtotime($r['jam_datang'])) : '';
        $pulang  = $r['jam_pulang'] ? date('H:i', strtotime($r['jam_pulang'])) : '';

        $html .= '<tr>'
            . '<td style="' . $base . $text . "background:{$bg};text-align:center;\">" . e($tanggal) . '</td>'
            . '<td style="' . $base . $text . "background:{$bg};text-align:center;\">" . excel_cell($r['nis']) . '</td>'
            . '<td style="' . $base . "background:{$bg};\">" . excel_cell($r[$nameKey]) . '</td>'
            . '<td style="' . $base . "background:{$bg};text-align:center;\">" . excel_cell($r['nama_kelas']) . '</td>'
            . '<td style="' . $base . "background:{$sbg};color:{$sfg};font-weight:bold;text-align:center;\">" . e($status) . '</td>'
            . '<td style="' . $base . $text . "background:{$bg};text-align:center;\">" . e($datang) . '</td>'
            . '<td style="' . $base . $text . "background:{$bg};text-align:center;\">" . e($pulang) . '</td>'
            . '<td style="' . $base . "background:{$bg};\">" . excel_cell($r['keterangan'] ?? '') . '</td>'
            . '</tr>';
    }

    return $html . '</table></body></html>';
}
