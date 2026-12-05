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
    $dir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'qr';
    $file = $dir . DIRECTORY_SEPARATOR . $code . '.png';
    if (! is_file($file)) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        require_once ROOTPATH . 'third_party/phpqrcode/qrlib.php';
        $tmp = $file . '.' . getmypid() . '.tmp';
        \QRcode::png($code, $tmp, QR_ECLEVEL_H, 10, 1);
        @rename($tmp, $file);
    }
    return base_url('assets/qr/' . $code . '.png');
}

function old_value(string $key, mixed $default = ''): mixed
{
    $post = service('request')->getPost($key);
    return $post !== null ? $post : $default;
}

function pdo_conn(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = config('Database')->default;
    $host = $config['hostname'];
    $port = (string) $config['port'];
    $db   = $config['database'];
    $user = $config['username'];
    $pass = $config['password'];
    $charset = $config['charset'] ?? 'utf8mb4';
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (is_array($config['encrypt'] ?? null) && ! empty($config['encrypt']['ssl_ca'])) {
        $ca = $config['encrypt']['ssl_ca'];
        if (is_file($ca)) {
            if (defined('Pdo\\Mysql::ATTR_SSL_CA')) {
                $options[\Pdo\Mysql::ATTR_SSL_CA] = $ca;
                $options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
            } else {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
        }
    }
    if (! empty($config['pConnect'])) {
        $options[PDO::ATTR_PERSISTENT] = true;
    }
    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

function db_now(): string
{
    return date('Y-m-d H:i:s');
}

function app_base_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = rtrim(str_replace('\\', '/', dirname($script)), '/.');
    return $base === '/' ? '' : $base;
}

function app_url(string $path = ''): string
{
    $base = rtrim((string) config('App')->baseURL, '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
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
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', "$year-$month-01");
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
