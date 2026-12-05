<?php

namespace Config;

use CodeIgniter\Database\Config;
use PDO;

class Database extends Config
{
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;
    public string $defaultGroup = 'default';

    public array $default = [
        'DSN'          => '',
        'hostname'     => '127.0.0.1',
        'username'     => 'root',
        'password'     => '',
        'database'     => 'sikha_db',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => (ENVIRONMENT !== 'production'),
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_general_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => 'db_',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => '',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => true,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        $host = $this->env('DB_HOST', $this->env('MYSQLHOST', (string) $this->default['hostname']));
        $port = (int) $this->env('DB_PORT', $this->env('MYSQLPORT', (string) $this->default['port']));
        $db   = $this->env('DB_NAME', $this->env('MYSQLDATABASE', (string) $this->default['database']));
        $user = $this->env('DB_USER', $this->env('MYSQLUSER', (string) $this->default['username']));
        $pass = $this->env('DB_PASSWORD', $this->env('MYSQLPASSWORD', (string) $this->default['password']));

        $this->default['hostname'] = $host;
        $this->default['port']     = $port;
        $this->default['database'] = $db;
        $this->default['username'] = $user;
        $this->default['password'] = $pass;

        $isRemote = ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
        if ($isRemote) {
            $caFile = ROOTPATH . 'certs' . DIRECTORY_SEPARATOR . 'isrgrootx1.pem';
            if (is_file($caFile)) {
                $encrypt = [
                    'ssl_verify' => true,
                    'ssl_ca'     => $caFile,
                ];
                if (defined('Pdo\\Mysql::ATTR_SSL_CA')) {
                    $encrypt['ssl_ca'] = $caFile;
                }
                $this->default['encrypt'] = $encrypt;
            }
        }

        if ($this->env('VERCEL', '') === '1') {
            $this->default['pConnect'] = true;
        }

        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
        }
    }

    private function env(string $key, string $default): string
    {
        $value = env($key);
        if ($value === null || $value === false || $value === '') {
            return $default;
        }
        return (string) $value;
    }
}
