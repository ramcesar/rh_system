<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Empleados con Baja';

$db = getDB();
$busqueda = trim($_GET['q'] ?? '');

$sql = "SELECT p.*, hl.fecha_ingreso, hl.fecha_baja, hl.motivo_baja, d.nombre as departamento, pu.nombre as puesto
        FROM personas p
        LEFT JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 0 AND hl.fecha_baja IS NOT NULL
        LEFT JOIN departamentos d ON hl.departamento_id = d.id
        LEFT JOIN puestos pu ON hl.puesto_id = pu.id
        WHERE p.estatus = 'baja'";
$params = [];
if ($busqueda) {
    $sql .= " AND (p.nombre LIKE ? OR p.apellido_paterno LIKE ? OR p.apellido_materno LIKE ?)";
    $like = "%$busqueda%";
    $params = [$like, $like, $like];
}
$sql .= " GROUP BY p.id ORDER BY hl.fecha_baja DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$bajas = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="badge bg-danger fs-6"><?= count($bajas) ?> baja(s)</span>
    <form class="d-flex gap-2" method="GET">
        <input type="search" class="form-control search-bar" name="q" placeholder="Buscar..." value="<?= limpiar($busqueda) ?>">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        <?php if ($busqueda): ?><a href="?" class="btn btn-outline-danger"><i class="bi bi-x"></i></a><?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($bajas)): ?>
            <div class="empty-state"><i class="bi bi-person-x"></i><p>No hay bajas registradas.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Empleado</th>
                        <th>Último Puesto</th>
                        <th>Fecha Ingreso</th>
                        <th>Fecha Baja</th>
                        <th>Motivo</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bajas as $b): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($b['foto']): ?>
                                    <img src="<?= APP_URL ?>/<?= limpiar($b['foto']) ?>" class="foto-empleado" alt="">
                                <?php else: ?>
                                    <div class="foto-placeholder" style="background:#6c757d"><?= strtoupper(substr($b['nombre'],0,1) . substr($b['apellido_paterno'],0,1)) ?></div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?= limpiar(nombreCompleto($b)) ?></div>
                                    <?= badgeEstatus('baja') ?>
                                </div>
                            </div>
                        </td>
                        <td class="small">
                            <div><?= limpiar($b['departamento'] ?? '—') ?></div>
                            <div class="text-muted"><?= limpiar($b['puesto'] ?? '—') ?></div>
                        </td>
                        <td class="small text-muted"><?= formatearFecha($b['fecha_ingreso']) ?></td>
                        <td class="small text-danger"><?= formatearFecha($b['fecha_baja']) ?></td>
                        <td class="small text-muted" style="max-width:200px"><?= limpiar(mb_substr($b['motivo_baja'] ?? '—', 0, 80)) ?><?= strlen($b['motivo_baja'] ?? '') > 80 ? '...' : '' ?></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= APP_URL ?>/modules/bajas/ver.php?id=<?= $b['id'] ?>" class="btn btn-outline-primary" title="Ver expediente" data-bs-toggle="tooltip"><i class="bi bi-eye"></i></a>
                                <a href="<?= APP_URL ?>/modules/bajas/reactivar.php?id=<?= $b['id'] ?>" class="btn btn-outline-success" title="Reactivar" data-bs-toggle="tooltip"><i class="bi bi-person-check"></i></a>
                                <a href="<?= APP_URL ?>/modules/bajas/eliminar.php?id=<?= $b['id'] ?>" class="btn btn-outline-danger" title="Eliminar definitivamente" data-bs-toggle="tooltip" data-confirm="¿Eliminar definitivamente este empleado? Se requerirá motivo."><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
