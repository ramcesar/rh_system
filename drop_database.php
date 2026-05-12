<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'Prohibido';
    exit(1);
}
require_once __DIR__ . '/config/database.php';
$confirm = null;
foreach ($argv as $arg) {
    if (strpos($arg, '--confirm=') === 0) {
        $confirm = substr($arg, 10);
        break;
    }
}
if (!$confirm || $confirm !== DB_NAME) {
    echo "Uso: php drop_database.php --confirm=" . DB_NAME . "\n";
    echo "Advertencia: esta acción eliminará la base de datos '" . DB_NAME . "'.\n";
    exit(2);
}
try {
    $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $pdo->exec("DROP DATABASE IF EXISTS `" . DB_NAME . "`");
    echo "Base de datos '" . DB_NAME . "' eliminada.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}
