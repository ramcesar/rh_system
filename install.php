<?php
/**
 * INSTALADOR DEL SISTEMA RH
 * Ejecutar UNA SOLA VEZ para configurar la base de datos y el usuario inicial
 * Eliminar este archivo después de la instalación por seguridad
 */

// ============================================================
// 1. Verificar que no se haya instalado antes
// ============================================================
$lockFile = __DIR__ . '/installed.lock';
if (file_exists($lockFile)) {
    die('<h2>⚠️ El sistema ya está instalado.</h2><p>Elimina <code>installed.lock</code> solo si deseas reinstalar.</p>');
}

// ============================================================
// 2. Configuración de instalación
// ============================================================
$config = [
    'db_host'   => 'localhost',
    'db_user'   => 'root',
    'db_pass'   => '',
    'db_name'   => 'rh_sistema',
    'admin_nombre' => 'Administrador RH',
    'admin_email'  => 'admin@empresa.com',
    'admin_pass'   => 'Admin123!',
];

$errores = [];
$paso = $_POST['paso'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $config['db_host']       = $_POST['db_host'] ?? 'localhost';
    $config['db_user']       = $_POST['db_user'] ?? 'root';
    $config['db_pass']       = $_POST['db_pass'] ?? '';
    $config['db_name']       = $_POST['db_name'] ?? 'rh_sistema';
    $config['admin_nombre']  = $_POST['admin_nombre'] ?? 'Administrador RH';
    $config['admin_email']   = $_POST['admin_email'] ?? 'admin@empresa.com';
    $config['admin_pass']    = $_POST['admin_pass'] ?? '';

    // Intentar conectar
    try {
        $pdo = new PDO("mysql:host={$config['db_host']};charset=utf8mb4", $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // Crear base de datos
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$config['db_name']}`");

        // Ejecutar SQL
        $sql = file_get_contents(__DIR__ . '/database.sql');
        // Quitar la primera parte de CREATE/USE ya que ya lo hicimos
        $sql = preg_replace('/^.*?CREATE TABLE/s', 'CREATE TABLE', $sql);
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try { $pdo->exec($statement); } catch (Exception $e) { /* ignorar errores de duplicados */ }
            }
        }

        // Actualizar usuario administrador
        $hash = password_hash($config['admin_pass'], PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE usuarios SET nombre=?, email=?, password=? WHERE id=1")->execute([
            $config['admin_nombre'],
            $config['admin_email'],
            $hash
        ]);

        // Actualizar config/database.php
        $configContent = "<?php\ndefine('DB_HOST', '{$config['db_host']}');\ndefine('DB_USER', '{$config['db_user']}');\ndefine('DB_PASS', '{$config['db_pass']}');\ndefine('DB_NAME', '{$config['db_name']}');\ndefine('DB_CHARSET', 'utf8mb4');\ndefine('APP_NAME', 'Sistema RH');\ndefine('APP_URL', 'http://' . \$_SERVER['HTTP_HOST'] . '/' . basename(dirname(__DIR__)));\ndefine('APP_VERSION', '1.0.0');\ndefine('SESSION_TIMEOUT', 300);\ndefine('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);\ndefine('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'application/pdf']);\ndefine('UPLOAD_ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'pdf']);\ndefine('UPLOAD_FOTO_MAX_SIZE', 2 * 1024 * 1024);\ndefine('UPLOAD_DOCS_PATH', __DIR__ . '/../uploads/documentos/');\ndefine('UPLOAD_FOTOS_PATH', __DIR__ . '/../uploads/fotos/');\nfunction getDB() {\n    static \$pdo = null;\n    if (\$pdo === null) {\n        try {\n            \$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;\n            \$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];\n            \$pdo = new PDO(\$dsn, DB_USER, DB_PASS, \$options);\n        } catch (PDOException \$e) {\n            die('Error de conexion: ' . \$e->getMessage());\n        }\n    }\n    return \$pdo;\n}\n";
        file_put_contents(__DIR__ . '/config/database.php', $configContent);

        // Crear .htaccess para proteger uploads
        file_put_contents(__DIR__ . '/uploads/.htaccess', "Options -Indexes\n<FilesMatch '\\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|htm|html|shtml|sh|cgi)$'>\n    Order allow,deny\n    Deny from all\n</FilesMatch>\n");

        // Lock file
        file_put_contents($lockFile, date('Y-m-d H:i:s'));
        $paso = 2;

    } catch (Exception $e) {
        $errores[] = 'Error de conexión: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación — Sistema RH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width:600px">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-gear me-2"></i>Instalación del Sistema RH</h4>
        </div>
        <div class="card-body p-4">
            <?php if ($paso == 2): ?>
                <div class="text-center py-3">
                    <div style="font-size:4rem">✅</div>
                    <h3 class="text-success mt-2">¡Instalación completada!</h3>
                    <p class="text-muted">El sistema ha sido configurado correctamente.</p>
                    <div class="alert alert-warning">
                        <strong>Importante:</strong> Elimina el archivo <code>install.php</code> del servidor por seguridad.
                    </div>
                    <a href="auth/login.php" class="btn btn-primary mt-2">Ir al Login</a>
                </div>
            <?php else: ?>
                <?php if (!empty($errores)): ?>
                <div class="alert alert-danger"><?php foreach ($errores as $e) echo "<div>$e</div>"; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <h5 class="mb-3">Configuración de Base de Datos</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Host</label>
                            <input type="text" class="form-control" name="db_host" value="<?= htmlspecialchars($config['db_host']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Base de Datos</label>
                            <input type="text" class="form-control" name="db_name" value="<?= htmlspecialchars($config['db_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Usuario DB</label>
                            <input type="text" class="form-control" name="db_user" value="<?= htmlspecialchars($config['db_user']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contraseña DB</label>
                            <input type="password" class="form-control" name="db_pass" value="<?= htmlspecialchars($config['db_pass']) ?>">
                        </div>
                    </div>
                    <h5 class="mb-3">Usuario Administrador</h5>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" name="admin_nombre" value="<?= htmlspecialchars($config['admin_nombre']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="admin_email" value="<?= htmlspecialchars($config['admin_email']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contraseña</label>
                            <input type="password" class="form-control" name="admin_pass" value="Admin123!" placeholder="Mínimo 8 caracteres">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-4"><i class="bi bi-play-circle me-1"></i>Instalar Sistema</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
