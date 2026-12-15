<?php

declare(strict_types=1);

foreach (['curl', 'json', 'hash', 'sodium'] as $ext) {
    if (!extension_loaded($ext)) {
        throw new \RuntimeException("缺少必需扩展 ext-{$ext}，请先启用该扩展");
    }
}

spl_autoload_register(function (string $class): void {
    $prefix = 'QQBot\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
