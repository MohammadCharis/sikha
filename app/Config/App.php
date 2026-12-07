<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    public string $baseURL                 = 'http://localhost:8080/';
    public array $allowedHostnames         = [];
    public string $indexPage               = '';
    public string $uriProtocol             = 'REQUEST_URI';
    public string $permittedURIChars       = 'a-z 0-9~%.:_\-';
    public string $defaultLocale           = 'id';
    public bool $negotiateLocale           = false;
    public array $supportedLocales         = ['id', 'en'];
    public string $appTimezone             = 'Asia/Jakarta';
    public string $charset                 = 'UTF-8';
    public bool $forceGlobalSecureRequests = false;
    public array $proxyIPs                 = [];
    public bool $CSPEnabled                = false;

    public function __construct()
    {
        parent::__construct();

        $this->indexPage = '';

        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '') {
            $protocol      = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $script        = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
            $base          = rtrim(str_replace('\\', '/', dirname($script)), '/.');
            $this->baseURL = $protocol . '://' . $host . ($base === '' || $base === '/' ? '/' : $base . '/');
        } elseif (env('app.baseURL')) {
            $this->baseURL = (string) env('app.baseURL');
        }
    }
}
