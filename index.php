<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

verificarSesion();

$pageTitle = 'Dashboard';

$db = getDB();

// Estadísticas
$stats = $db->query("
    SELECT 
        SUM(estatus='aspirante') as aspirantes,
        SUM(estatus='activo') as activos,
        SUM(estatus='baja') as bajas,
        COUNT(*) as total
    FROM personas
")->fetch();

// Últimos ingresos
$ultimosIngresos = $db->query("
    SELECT p.*, hl.fecha_ingreso, d.nombre as departamento, pu.nombre as puesto
    FROM personas p
    LEFT JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 1
    LEFT JOIN departamentos d ON hl.departamento_id = d.id
    LEFT JOIN puestos pu ON hl.puesto_id = pu.id
    WHERE p.estatus = 'activo'
    ORDER BY hl.fecha_ingreso DESC
    LIMIT 5
")->fetchAll();

// Últimas incidencias
$ultimasIncidencias = $db->query("
    SELECT i.*, p.nombre, p.apellido_paterno, p.apellido_materno
    FROM incidencias i
    JOIN personas p ON i.persona_id = p.id
    ORDER BY i.created_at DESC
    LIMIT 5
")->fetchAll();

// Últimos aspirantes
$ultimosAspirantes = $db->query("
    SELECT * FROM personas WHERE estatus = 'aspirante' ORDER BY created_at DESC LIMIT 5
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-total card">
            <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
            <div class="stat-label">Total personas</div>
            <div class="stat-icon"><i class="bi bi-people"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-activo card">
            <div class="stat-number"><?= $stats['activos'] ?? 0 ?></div>
            <div class="stat-label">Empleados activos</div>
            <div class="stat-icon"><i class="bi bi-person-check"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-aspirante card">
            <div class="stat-number"><?= $stats['aspirantes'] ?? 0 ?></div>
            <div class="stat-label">Aspirantes</div>
            <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-baja card">
            <div class="stat-number"><?= $stats['bajas'] ?? 0 ?></div>
            <div class="stat-label">Bajas</div>
            <div class="stat-icon"><i class="bi bi-person-x"></i></div>
        </div>
    </div>
</div>

<!-- ACCIONES RÁPIDAS -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="text-muted me-2 fw-semibold small">Acciones rápidas:</span>
                    <a href="<?= APP_URL ?>/modules/aspirantes/form.php" class="btn btn-sm btn-warning">
                        <i class="bi bi-plus-circle me-1"></i> Nuevo Aspirante
                    </a>
                    <a href="<?= APP_URL ?>/modules/empleados/form.php" class="btn btn-sm btn-success">
                        <i class="bi bi-plus-circle me-1"></i> Nuevo Empleado
                    </a>
                    <a href="<?= APP_URL ?>/modules/reportes/index.php" class="btn btn-sm btn-primary">
                        <i class="bi bi-file-earmark-bar-graph me-1"></i> Generar Reporte
                    </a>
                    <a href="<?= APP_URL ?>/modules/catalogos/index.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-gear me-1"></i> Catálogos
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- ÚLTIMOS EMPLEADOS ACTIVOS -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-check me-2 text-success"></i>Últimos ingresos activos</span>
                <a href="<?= APP_URL ?>/modules/empleados/index.php" class="btn btn-sm btn-outline-primary">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($ultimosIngresos)): ?>
                    <div class="empty-state"><i class="bi bi-inbox"></i>No hay empleados activos aún.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Empleado</th>
                                <th>Puesto</th>
                                <th>Ingreso</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ultimosIngresos as $e): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($e['foto']): ?>
                                            <img src="<?= APP_URL ?>/<?= $e['foto'] ?>" class="foto-empleado" alt="">
                                        <?php else: ?>
                                            <div class="foto-placeholder"><?= strtoupper(substr($e['nombre'],0,1) . substr($e['apellido_paterno'],0,1)) ?></div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-semibold" style="font-size:0.875rem"><?= limpiar(nombreCompleto($e)) ?></div>
                                            <div class="text-muted" style="font-size:0.75rem"><?= limpiar($e['departamento'] ?? '—') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small"><?= limpiar($e['puesto'] ?? '—') ?></td>
                                <td class="small text-muted"><?= formatearFecha($e['fecha_ingreso']) ?></td>
                                <td>
                                    <a href="<?= APP_URL ?>/modules/empleados/ver.php?id=<?= $e['id'] ?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2" style="font-size:0.75rem">Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- PANEL DERECHO -->
    <div class="col-lg-5">
        <!-- ASPIRANTES RECIENTES -->
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-hourglass-split me-2 text-warning"></i>Aspirantes recientes</span>
                <a href="<?= APP_URL ?>/modules/aspirantes/index.php" class="btn btn-sm btn-outline-warning">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($ultimosAspirantes)): ?>
                    <div class="empty-state py-3"><i class="bi bi-inbox"></i>Sin aspirantes.</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($ultimosAspirantes as $a): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-3">
                        <div>
                            <div class="fw-semibold small"><?= limpiar(nombreCompleto($a)) ?></div>
                            <div class="text-muted" style="font-size:0.75rem"><?= formatearFecha($a['created_at'], 'd/m/Y') ?></div>
                        </div>
                        <a href="<?= APP_URL ?>/modules/aspirantes/ver.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.75rem">Ver</a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- ÚLTIMAS INCIDENCIAS -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-text me-2 text-danger"></i>Incidencias recientes</span>
                <a href="<?= APP_URL ?>/modules/incidencias/index.php" class="btn btn-sm btn-outline-danger">Ver todas</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($ultimasIncidencias)): ?>
                    <div class="empty-state py-3"><i class="bi bi-journal"></i>Sin incidencias.</div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($ultimasIncidencias as $inc): ?>
                    <li class="list-group-item px-3">
                        <div class="fw-semibold small"><?= limpiar($inc['nombre'] . ' ' . $inc['apellido_paterno']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem"><?= formatearFecha($inc['fecha_evento']) ?> — <?= limpiar(mb_substr($inc['descripcion'], 0, 60)) ?>...</div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
