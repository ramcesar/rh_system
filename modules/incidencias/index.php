<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Incidencias';

$db = getDB();
$busqueda = trim($_GET['q'] ?? '');

$sql = "SELECT i.*, CONCAT(p.nombre,' ',p.apellido_paterno) as persona_nombre, p.id as pid, p.estatus, u.nombre as registrado_nombre
        FROM incidencias i
        JOIN personas p ON i.persona_id = p.id
        LEFT JOIN usuarios u ON i.registrado_por = u.id
        WHERE 1=1";
$params = [];
if ($busqueda) {
    $sql .= " AND (p.nombre LIKE ? OR p.apellido_paterno LIKE ? OR i.descripcion LIKE ?)";
    $like = "%$busqueda%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY i.fecha_evento DESC LIMIT 200";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$incidencias = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="badge bg-danger fs-6"><?= count($incidencias) ?> incidencia(s)</span>
    <div class="d-flex gap-2">
        <form class="d-flex gap-2" method="GET">
            <input type="search" class="form-control search-bar" name="q" placeholder="Buscar..." value="<?= limpiar($busqueda) ?>">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            <?php if ($busqueda): ?><a href="?" class="btn btn-outline-danger"><i class="bi bi-x"></i></a><?php endif; ?>
        </form>
        <a href="<?= APP_URL ?>/modules/incidencias/form.php" class="btn btn-outline-danger">
            <i class="bi bi-plus-circle me-1"></i>Nueva Incidencia
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($incidencias)): ?>
            <div class="empty-state"><i class="bi bi-journal-check"></i><p>Sin incidencias registradas.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Empleado</th><th>Fecha Evento</th><th>Descripción</th><th>Registrado por</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($incidencias as $inc): ?>
                <tr>
                    <td class="small">
                        <?php $modulo = $inc['estatus'] === 'activo' ? 'empleados' : ($inc['estatus'] === 'baja' ? 'bajas' : 'aspirantes'); ?>
                        <a href="<?= APP_URL ?>/modules/<?= $modulo ?>/ver.php?id=<?= $inc['pid'] ?>" class="fw-semibold"><?= limpiar($inc['persona_nombre']) ?></a>
                        <?= badgeEstatus($inc['estatus']) ?>
                    </td>
                    <td class="small"><?= formatearFecha($inc['fecha_evento']) ?></td>
                    <td class="small"><?= limpiar(mb_substr($inc['descripcion'], 0, 100)) ?><?= mb_strlen($inc['descripcion']) > 100 ? '...' : '' ?></td>
                    <td class="small text-muted"><?= limpiar($inc['registrado_nombre'] ?? '—') ?></td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <a href="<?= APP_URL ?>/modules/incidencias/form.php?id=<?= $inc['id'] ?>&persona_id=<?= $inc['pid'] ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                            <a href="<?= APP_URL ?>/modules/incidencias/eliminar.php?id=<?= $inc['id'] ?>&persona_id=<?= $inc['pid'] ?>" class="btn btn-outline-danger btn-sm" data-confirm="¿Eliminar incidencia?"><i class="bi bi-trash"></i></a>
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
