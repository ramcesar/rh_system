<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Documentos';

$db = getDB();
$busqueda = trim($_GET['q'] ?? '');

$sql = "SELECT doc.*, cd.nombre as categoria, CONCAT(p.nombre,' ',p.apellido_paterno,' ',COALESCE(p.apellido_materno,'')) as persona_nombre, p.id as pid, p.estatus
        FROM documentos doc
        LEFT JOIN categorias_documentos cd ON doc.categoria_id = cd.id
        LEFT JOIN personas p ON doc.persona_id = p.id
        WHERE 1=1";
$params = [];
if ($busqueda) {
    $sql .= " AND (p.nombre LIKE ? OR p.apellido_paterno LIKE ? OR cd.nombre LIKE ? OR doc.nombre_original LIKE ?)";
    $like = "%$busqueda%";
    $params = [$like, $like, $like, $like];
}
$sql .= " ORDER BY doc.created_at DESC LIMIT 200";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$documentos = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="badge bg-primary fs-6"><?= count($documentos) ?> documento(s)</span>
    <form class="d-flex gap-2" method="GET">
        <input type="search" class="form-control search-bar" name="q" placeholder="Buscar por persona o categoría..." value="<?= limpiar($busqueda) ?>">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        <?php if ($busqueda): ?><a href="?" class="btn btn-outline-danger"><i class="bi bi-x"></i></a><?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($documentos)): ?>
            <div class="empty-state"><i class="bi bi-folder2-open"></i><p>No hay documentos.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Persona</th><th>Categoría</th><th>Archivo</th><th>Tamaño</th><th>Fecha</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($documentos as $doc): ?>
                <tr>
                    <td class="small">
                        <?php $modulo = $doc['estatus'] === 'activo' ? 'empleados' : ($doc['estatus'] === 'baja' ? 'bajas' : 'aspirantes'); ?>
                        <a href="<?= APP_URL ?>/modules/<?= $modulo ?>/ver.php?id=<?= $doc['pid'] ?>"><?= limpiar($doc['persona_nombre']) ?></a>
                        <div><?= badgeEstatus($doc['estatus']) ?></div>
                    </td>
                    <td><span class="badge bg-primary"><?= limpiar($doc['categoria'] ?? 'Otro') ?></span></td>
                    <td class="small"><i class="bi bi-<?= $doc['tipo_mime'] === 'application/pdf' ? 'file-pdf text-danger' : 'file-image text-primary' ?> me-1"></i><?= limpiar($doc['nombre_original']) ?></td>
                    <td class="small text-muted"><?= formatearTamanio($doc['tamanio']) ?></td>
                    <td class="small text-muted"><?= formatearFecha($doc['created_at'], 'd/m/Y') ?></td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <a href="<?= APP_URL ?>/<?= limpiar($doc['ruta']) ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye"></i></a>
                            <a href="<?= APP_URL ?>/modules/documentos/eliminar.php?id=<?= $doc['id'] ?>&persona_id=<?= $doc['pid'] ?>" class="btn btn-outline-danger btn-sm" data-confirm="¿Eliminar este documento?"><i class="bi bi-trash"></i></a>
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
