<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

define('SALES_CSV_PATH', getenv('SALES_CSV') ?: dirname(__DIR__) . '/data/sales.csv');
define('UPLOAD_DIR', getenv('UPLOAD_DIR') ?: dirname(__DIR__) . '/storage/uploads');
