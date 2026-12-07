<?php

use CodeIgniter\Boot;
use Config\Paths;

$minPhpVersion = '8.2';
if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
    header('HTTP/1.1 503 Service Unavailable.', true, 503);
    echo 'PHP '.$minPhpVersion.' or newer is required. Current version: '.PHP_VERSION;
    exit(1);
}

if (! isset($_SERVER['CI_ENVIRONMENT']) || $_SERVER['CI_ENVIRONMENT'] === '') {
    $env = $_SERVER['CI_ENV'] ?? getenv('CI_ENVIRONMENT');
    $_SERVER['CI_ENVIRONMENT'] = ($env !== false && $env !== null && $env !== '') ? $env : 'development';
}

define('FCPATH', __DIR__.DIRECTORY_SEPARATOR);

if (getcwd().DIRECTORY_SEPARATOR !== FCPATH) {
    chdir(FCPATH);
}

require FCPATH.'app/Config/Paths.php';

$paths = new Paths();

require $paths->systemDirectory.'/Boot.php';

exit(Boot::bootWeb($paths));
