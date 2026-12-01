<?php
/**
 * core/bootstrap.php
 * Configuração central de caminhos (ROOT_PATH, BASE_URL) e autoloading PSR-like.
 * Projeto: Copa Interclasse Handebol ("Dynamo")
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
    $rootDir = str_replace('\\', '/', ROOT_PATH);
    if ($docRoot !== '' && str_starts_with($rootDir, $docRoot)) {
        $base = substr($rootDir, strlen($docRoot));
        define('BASE_URL', $base === '/' ? '' : rtrim($base, '/'));
    } else {
        define('BASE_URL', '/dynamo_projeto');
    }
}

spl_autoload_register(static function (string $className): void {
    $directories = [
        ROOT_PATH . '/core/',
        ROOT_PATH . '/app/models/',
        ROOT_PATH . '/app/controllers/',
    ];

    foreach ($directories as $dir) {
        $file = $dir . $className . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
