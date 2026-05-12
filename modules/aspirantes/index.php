<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Aspirantes';

$db = getDB();

$busqueda = trim($_GET['q'] ?? '');
$sql = "SELECT p.* FROM personas p WHERE p.estatus = 'aspirante'";
$params = [];
if ($busqueda) {
    $sql .= " AND (p.nombre LIKE ? OR p.apellido_paterno LIKE ? OR p.apellido_materno LIKE ? OR p.curp LIKE ? OR p.rfc LIKE ? OR p.email LIKE ?)";
    $like = "%$busqueda%";
    $params = array_fill(0, 6, $like);
}
$sql .= " ORDER BY p.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$aspirantes = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="badge bg-warning text-dark fs-6"><?= count($aspirantes) ?> aspirante(s)</span>
    </div>
    <div class="d-flex gap-2">
        <form class="d-flex gap-2" method="GET">
            <input type="search" class="form-control search-bar" name="q" placeholder="Buscar..." value="<?= limpiar($busqueda) ?>">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            <?php if ($busqueda): ?><a href="?" class="btn btn-outline-danger"><i class="bi bi-x"></i></a><?php endif; ?>
        </form>
        <a href="<?= APP_URL ?>/modules/aspirantes/form.php" class="btn btn-warning">
            <i class="bi bi-plus-circle me-1"></i> Nuevo Aspirante
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($aspirantes)): ?>
            <div class="empty-state">
                <i class="bi bi-hourglass-split"></i>
                <p class="fw-semibold">No hay aspirantes registrados<?= $busqueda ? " con \"$busqueda\"" : '' ?>.</p>
                <?php if (!$busqueda): ?>
                <a href="<?= APP_URL ?>/modules/aspirantes/form.php" class="btn btn-warning mt-2">Registrar primer aspirante</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Aspirante</th>
                        <th>CURP / RFC</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Registrado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($aspirantes as $a): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($a['foto']): ?>
                                    <img src="<?= APP_URL ?>/<?= limpiar($a['foto']) ?>" class="foto-empleado" alt="">
                                <?php else: ?>
                                    <div class="foto-placeholder"><?= strtoupper(substr($a['nombre'],0,1) . substr($a['apellido_paterno'],0,1)) ?></div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?= limpiar(nombreCompleto($a)) ?></div>
                                    <?= badgeEstatus($a['estatus']) ?>
                                </div>
                            </div>
                        </td>
                        <td class="small">
                            <?= $a['curp'] ? limpiar($a['curp']) : '<span class="text-muted">—</span>' ?><br>
                            <?= $a['rfc'] ? '<span class="text-muted">' . limpiar($a['rfc']) . '</span>' : '' ?>
                        </td>
                        <td class="small"><?= limpiar($a['telefono'] ?: $a['celular'] ?: '—') ?></td>
                        <td class="small"><?= limpiar($a['email'] ?: '—') ?></td>
                        <td class="small text-muted"><?= formatearFecha($a['created_at'], 'd/m/Y') ?></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= APP_URL ?>/modules/aspirantes/ver.php?id=<?= $a['id'] ?>" class="btn btn-outline-primary" title="Ver expediente" data-bs-toggle="tooltip"><i class="bi bi-eye"></i></a>
                                <a href="<?= APP_URL ?>/modules/aspirantes/form.php?id=<?= $a['id'] ?>" class="btn btn-outline-secondary" title="Editar" data-bs-toggle="tooltip"><i class="bi bi-pencil"></i></a>
                                <a href="<?= APP_URL ?>/modules/aspirantes/contratar.php?id=<?= $a['id'] ?>" class="btn btn-outline-success" title="Contratar como empleado" data-bs-toggle="tooltip"><i class="bi bi-person-check"></i></a>
                                <a href="<?= APP_URL ?>/modules/aspirantes/eliminar.php?id=<?= $a['id'] ?>" class="btn btn-outline-danger" title="Eliminar" data-bs-toggle="tooltip" data-confirm="¿Eliminar este aspirante? Esta acción no se puede deshacer."><i class="bi bi-trash"></i></a>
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
