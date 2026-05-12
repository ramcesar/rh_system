<?php
// includes/header.php
// Requiere que $pageTitle esté definido antes de incluir
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/functions.php';
}
verificarSesion();
$usuario = getUsuarioActual();
$iniciales = '';
if (!empty($usuario['nombre'])) {
    $partes = explode(' ', $usuario['nombre']);
    $iniciales .= strtoupper($partes[0][0] ?? '');
    if (isset($partes[1])) {
        $iniciales .= strtoupper($partes[1][0] ?? '');
    }
}
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

function navActive($pages) {
    global $currentPage, $currentDir;
    $pages = is_array($pages) ? $pages : [$pages];
    foreach ($pages as $p) {
        if (str_contains($p, '/')) {
            [$d, $pg] = explode('/', $p);
            if ($currentDir === $d && ($pg === '*' || $currentPage === $pg)) return 'active';
        } else {
            if ($currentPage === $p) return 'active';
        }
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= limpiar($pageTitle ?? 'Panel') ?> — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <link rel="shortcut icon" href="<?= APP_URL ?>/favicon.ico" type="image/x-icon">
    <meta name="app-url" content="<?= APP_URL ?>">
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <a class="sidebar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>/index.php">
        <img src="<?= APP_URL ?>/assets/img/gnsys-expansion.png" alt="Logo" style="max-width: 150px; height: auto;">
    </a>

    <nav class="mt-2">
        <div class="sidebar-section">Principal</div>
        <a class="nav-link <?= navActive('index') ?>" href="<?= APP_URL ?>/index.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="sidebar-section">Personas</div>
        <a class="nav-link <?= navActive(['aspirantes/*']) ?>" href="<?= APP_URL ?>/modules/aspirantes/index.php">
            <i class="bi bi-hourglass-split"></i> Aspirantes
        </a>
        <a class="nav-link <?= navActive(['empleados/*']) ?>" href="<?= APP_URL ?>/modules/empleados/index.php">
            <i class="bi bi-person-check"></i> Empleados Activos
        </a>
        <a class="nav-link <?= navActive(['bajas/*']) ?>" href="<?= APP_URL ?>/modules/bajas/index.php">
            <i class="bi bi-person-x"></i> Bajas
        </a>

        <div class="sidebar-section">Expedientes</div>
        <a class="nav-link <?= navActive(['incidencias/*']) ?>" href="<?= APP_URL ?>/modules/incidencias/index.php">
            <i class="bi bi-journal-text"></i> Incidencias
        </a>
        <a class="nav-link <?= navActive(['documentos/*']) ?>" href="<?= APP_URL ?>/modules/documentos/index.php">
            <i class="bi bi-folder2-open"></i> Documentos
        </a>

        <div class="sidebar-section">Configuración</div>
        <a class="nav-link <?= navActive(['catalogos/*']) ?>" href="<?= APP_URL ?>/modules/catalogos/index.php">
            <i class="bi bi-grid"></i> Departamentos y Puestos
        </a>
        <a class="nav-link <?= navActive(['reportes/*']) ?>" href="<?= APP_URL ?>/modules/reportes/index.php">
            <i class="bi bi-file-earmark-bar-graph"></i> Reportes
        </a>
        <a class="nav-link <?= navActive(['log/*']) ?>" href="<?= APP_URL ?>/modules/log/index.php">
            <i class="bi bi-shield-check"></i> Log de Accesos
        </a>
        <a class="nav-link <?= navActive(['usuarios/*']) ?>" href="<?= APP_URL ?>/modules/usuarios/index.php">
            <i class="bi bi-person-gear"></i> Gestión de Usuarios
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-lock-fill"></i>
            <span>Sesión segura</span>
        </div>
    </div>
</aside>

<!-- TOPBAR -->
<header class="topbar">
    <button class="btn btn-sm btn-light d-md-none" onclick="document.getElementById('sidebar').classList.toggle('show')">
        <i class="bi bi-list"></i>
    </button>
    <h1 class="page-title"><?= limpiar($pageTitle ?? 'Panel') ?></h1>
    <div class="user-info">
        <div class="text-end me-2 d-none d-sm-block">
            <div class="fw-semibold lh-1"><?= limpiar($usuario['nombre']) ?></div>
            <div class="text-muted small">Administrador RH</div>
        </div>
        <?php if (!empty($_SESSION['usuario_foto'])): ?>
            <img src="<?= APP_URL ?>/<?= limpiar($_SESSION['usuario_foto']) ?>" class="avatar" alt="Avatar" style="object-fit: cover; border: 2px solid var(--azul-claro);">
        <?php else: ?>
            <div class="avatar"><?= $iniciales ?></div>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/auth/logout.php" class="btn btn-outline-danger btn-sm ms-2" title="Cerrar Sesión">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</header>

<!-- CONTENIDO -->
<main class="main-content">
<?php mostrarFlash(); ?>
