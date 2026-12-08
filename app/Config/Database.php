<?php

namespace Config;

use CodeIgniter\Database\Config;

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
        'DBDebug'      => true,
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
        'strictOn'    => false,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();
        $this->default['DBDebug'] = ENVIRONMENT !== 'production';

        $host = $this->env('database.default.hostname', $this->env('DB_HOST', $this->env('MYSQLHOST', (string) $this->default['hostname'])));
        $port = (int) $this->env('database.default.port', $this->env('DB_PORT', $this->env('MYSQLPORT', (string) $this->default['port'])));
        $db   = $this->env('database.default.database', $this->env('DB_NAME', $this->env('MYSQLDATABASE', (string) $this->default['database'])));
        $user = $this->env('database.default.username', $this->env('DB_USER', $this->env('MYSQLUSER', (string) $this->default['username'])));
        $pass = $this->env('database.default.password', $this->env('DB_PASSWORD', $this->env('MYSQLPASSWORD', (string) $this->default['password'])));

        $this->default['hostname'] = $host;
        $this->default['port']     = $port;
        $this->default['database'] = $db;
        $this->default['username'] = $user;
        $this->default['password'] = $pass;
        $this->default['DBDriver'] = $this->env('database.default.DBDriver', (string) $this->default['DBDriver']);
        $this->default['DBPrefix'] = $this->env('database.default.DBPrefix', (string) $this->default['DBPrefix']);

        $isRemote = ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
        if ($isRemote) {
            $caFile = ROOTPATH . 'certs' . DIRECTORY_SEPARATOR . 'isrgrootx1.pem';
            if (is_file($caFile)) {
                $this->default['encrypt'] = ['ssl_verify' => true, 'ssl_ca' => $caFile];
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
