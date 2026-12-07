<?php

use CodeIgniter\CodingStandard\CodeIgniter4;
use Nexus\CsConfig\Factory;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->files()
    ->name('*.php')
    ->in([
        __DIR__ . '/app',
        __DIR__ . '/config',
        __DIR__ . '/includes',
        __DIR__ . '/tools',
    ])
    ->notName('*.gitkeep')
    ->append([
        __DIR__ . '/public/index.php',
    ]);

return Factory::create(new CodeIgniter4(), [], [
    'finder'     => $finder,
    'usingCache' => false,
])->forProjects();
