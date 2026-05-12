<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Reportes';

$db = getDB();

// Estadísticas rápidas para el reporte
$stats = $db->query("SELECT SUM(estatus='aspirante') as aspirantes, SUM(estatus='activo') as activos, SUM(estatus='baja') as bajas, COUNT(*) as total FROM personas")->fetch();
$porDepto = $db->query("SELECT d.nombre, COUNT(p.id) as total FROM personas p JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 1 JOIN departamentos d ON hl.departamento_id = d.id WHERE p.estatus = 'activo' GROUP BY d.id ORDER BY total DESC")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-file-earmark-bar-graph me-2"></i>Generar Reportes</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card border h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-person-check text-success" style="font-size:2.5rem"></i>
                                <h5 class="mt-2">Empleados Activos</h5>
                                <p class="text-muted small">Lista completa de empleados activos con datos laborales</p>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=activos&formato=html" target="_blank" class="btn btn-outline-success btn-sm me-1">
                                    <i class="bi bi-eye me-1"></i>Vista previa
                                </a>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=activos&formato=csv" class="btn btn-success btn-sm">
                                    <i class="bi bi-download me-1"></i>Excel/CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-hourglass-split text-warning" style="font-size:2.5rem"></i>
                                <h5 class="mt-2">Aspirantes</h5>
                                <p class="text-muted small">Listado de aspirantes registrados en el sistema</p>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=aspirantes&formato=html" target="_blank" class="btn btn-outline-warning btn-sm me-1">
                                    <i class="bi bi-eye me-1"></i>Vista previa
                                </a>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=aspirantes&formato=csv" class="btn btn-warning btn-sm">
                                    <i class="bi bi-download me-1"></i>Excel/CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-person-x text-danger" style="font-size:2.5rem"></i>
                                <h5 class="mt-2">Bajas</h5>
                                <p class="text-muted small">Historial de empleados que causaron baja</p>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=bajas&formato=html" target="_blank" class="btn btn-outline-danger btn-sm me-1">
                                    <i class="bi bi-eye me-1"></i>Vista previa
                                </a>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=bajas&formato=csv" class="btn btn-danger btn-sm">
                                    <i class="bi bi-download me-1"></i>Excel/CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-journal-text text-dark" style="font-size:2.5rem"></i>
                                <h5 class="mt-2">Incidencias</h5>
                                <p class="text-muted small">Reporte de incidencias registradas en el sistema</p>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=incidencias&formato=html" target="_blank" class="btn btn-outline-secondary btn-sm me-1">
                                    <i class="bi bi-eye me-1"></i>Vista previa
                                </a>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=incidencias&formato=csv" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-download me-1"></i>Excel/CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-people text-primary" style="font-size:2.5rem"></i>
                                <h5 class="mt-2">Directorio Completo</h5>
                                <p class="text-muted small">Todas las personas registradas en el sistema</p>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=todos&formato=html" target="_blank" class="btn btn-outline-primary btn-sm me-1">
                                    <i class="bi bi-eye me-1"></i>Vista previa
                                </a>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=todos&formato=csv" class="btn btn-primary btn-sm">
                                    <i class="bi bi-download me-1"></i>Excel/CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100 shadow-sm">
                            <div class="card-body text-center">
                                <i class="bi bi-clipboard-check text-info" style="font-size:2.5rem"></i>
                                <h5 class="mt-2">Evaluaciones</h5>
                                <p class="text-muted small">Resultados de exámenes psicométricos y técnicos</p>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=evaluaciones&formato=html" target="_blank" class="btn btn-outline-info btn-sm me-1">
                                    <i class="bi bi-eye me-1"></i>Vista previa
                                </a>
                                <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=evaluaciones&formato=csv" class="btn btn-info btn-sm text-white">
                                    <i class="bi bi-download me-1"></i>Excel/CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RESUMEN ESTADÍSTICO -->
<div class="row g-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-bar-chart me-2"></i>Resumen General</div>
            <div class="card-body">
                <table class="table table-sm">
                    <tbody>
                        <tr><td>Total de personas</td><td class="fw-bold text-end"><?= $stats['total'] ?></td></tr>
                        <tr><td><span class="badge bg-success me-1">Activos</span>Empleados activos</td><td class="fw-bold text-end text-success"><?= $stats['activos'] ?></td></tr>
                        <tr><td><span class="badge bg-warning text-dark me-1">Aspirantes</span></td><td class="fw-bold text-end text-warning"><?= $stats['aspirantes'] ?></td></tr>
                        <tr><td><span class="badge bg-danger me-1">Bajas</span></td><td class="fw-bold text-end text-danger"><?= $stats['bajas'] ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-building me-2"></i>Activos por Departamento</div>
            <div class="card-body">
                <?php if (empty($porDepto)): ?>
                    <p class="text-muted text-center">Sin datos.</p>
                <?php else: ?>
                <?php foreach ($porDepto as $dep): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small"><?= limpiar($dep['nombre']) ?></span>
                    <span class="badge bg-primary rounded-pill"><?= $dep['total'] ?></span>
                </div>
                <div class="progress mb-2" style="height:6px">
                    <div class="progress-bar" style="width:<?= ($dep['total'] / max(1, $stats['activos'])) * 100 ?>%"></div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
