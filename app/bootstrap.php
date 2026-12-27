<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';

date_default_timezone_set('Asia/Kolkata');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1'); // keeps passwords out of the log
ini_set('error_log', ROOT . '/storage/logs/app.log');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';
