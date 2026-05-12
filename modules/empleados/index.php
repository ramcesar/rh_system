<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Empleados Activos';

$db = getDB();
$busqueda = trim($_GET['q'] ?? '');
$depto_filter = intval($_GET['departamento'] ?? 0);

$sql = "SELECT p.*, hl.fecha_ingreso, hl.salario, d.nombre as departamento, pu.nombre as puesto
        FROM personas p
        LEFT JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 1
        LEFT JOIN departamentos d ON hl.departamento_id = d.id
        LEFT JOIN puestos pu ON hl.puesto_id = pu.id
        WHERE p.estatus = 'activo'";
$params = [];
if ($busqueda) {
    $sql .= " AND (p.nombre LIKE ? OR p.apellido_paterno LIKE ? OR p.apellido_materno LIKE ? OR p.curp LIKE ? OR p.email LIKE ?)";
    $like = "%$busqueda%";
    $params = array_fill(0, 5, $like);
}
if ($depto_filter) {
    $sql .= " AND hl.departamento_id = ?";
    $params[] = $depto_filter;
}
$sql .= " ORDER BY p.apellido_paterno, p.nombre";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$empleados = $stmt->fetchAll();
$departamentos = getDepartamentos();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <span class="badge bg-success fs-6"><?= count($empleados) ?> empleado(s) activo(s)</span>
    <div class="d-flex gap-2 flex-wrap">
        <form class="d-flex gap-2" method="GET">
            <input type="search" class="form-control search-bar" name="q" placeholder="Buscar..." value="<?= limpiar($busqueda) ?>">
            <select class="form-select" name="departamento" style="max-width:180px">
                <option value="">Todos los deptos.</option>
                <?php foreach ($departamentos as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $depto_filter == $d['id'] ? 'selected' : '' ?>><?= limpiar($d['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            <?php if ($busqueda || $depto_filter): ?><a href="?" class="btn btn-outline-danger"><i class="bi bi-x"></i></a><?php endif; ?>
        </form>
        <a href="<?= APP_URL ?>/modules/empleados/form.php" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i>Nuevo Empleado
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($empleados)): ?>
            <div class="empty-state"><i class="bi bi-person-check"></i><p>No hay empleados activos<?= $busqueda ? " con \"$busqueda\"" : '' ?>.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Empleado</th>
                        <th>Departamento / Puesto</th>
                        <th>Teléfono</th>
                        <th>Fecha Ingreso</th>
                        <th>Salario</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($empleados as $e): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($e['foto']): ?>
                                    <img src="<?= APP_URL ?>/<?= limpiar($e['foto']) ?>" class="foto-empleado" alt="">
                                <?php else: ?>
                                    <div class="foto-placeholder"><?= strtoupper(substr($e['nombre'],0,1) . substr($e['apellido_paterno'],0,1)) ?></div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?= limpiar(nombreCompleto($e)) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem"><?= limpiar($e['email'] ?: '—') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="small">
                            <div><?= limpiar($e['departamento'] ?? '—') ?></div>
                            <div class="text-muted"><?= limpiar($e['puesto'] ?? '—') ?></div>
                        </td>
                        <td class="small"><?= limpiar($e['telefono'] ?: $e['celular'] ?: '—') ?></td>
                        <td class="small text-muted"><?= formatearFecha($e['fecha_ingreso']) ?></td>
                        <td class="small"><?= $e['salario'] ? formatearMonto($e['salario']) : '—' ?></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= APP_URL ?>/modules/empleados/ver.php?id=<?= $e['id'] ?>" class="btn btn-outline-primary" title="Ver expediente" data-bs-toggle="tooltip"><i class="bi bi-eye"></i></a>
                                <a href="<?= APP_URL ?>/modules/empleados/form.php?id=<?= $e['id'] ?>" class="btn btn-outline-secondary" title="Editar" data-bs-toggle="tooltip"><i class="bi bi-pencil"></i></a>
                                <a href="<?= APP_URL ?>/modules/empleados/baja.php?id=<?= $e['id'] ?>" class="btn btn-outline-danger" title="Dar de baja" data-bs-toggle="tooltip"><i class="bi bi-person-x"></i></a>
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
