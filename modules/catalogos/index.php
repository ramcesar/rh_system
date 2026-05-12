<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Departamentos y Puestos';

$db = getDB();
$tab = $_GET['tab'] ?? 'departamentos';

// --- Procesar formularios ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar_departamento') {
        $nombre = trim($_POST['nombre'] ?? '');
        $desc = trim($_POST['descripcion'] ?? '');
        $id = intval($_POST['id'] ?? 0);

        // Validar si el nombre ya existe (excluyendo el actual si es edición)
        $stmt_check = $db->prepare("SELECT id FROM departamentos WHERE nombre = ? AND id != ?");
        $stmt_check->execute([$nombre, $id]);
        if ($stmt_check->fetch()) {
            setFlash('error', "El departamento '$nombre' ya existe.");
        } else {
            if ($id) {
                $db->prepare("UPDATE departamentos SET nombre=?, descripcion=?, activo=1 WHERE id=?")->execute([$nombre, $desc, $id]);
                setFlash('success', 'Departamento actualizado y reactivado.');
            } else {
                $db->prepare("INSERT INTO departamentos (nombre, descripcion) VALUES (?,?)")->execute([$nombre, $desc]);
                setFlash('success', 'Departamento creado.');
            }
        }
        redirect(APP_URL . '/modules/catalogos/index.php?tab=departamentos');
    }

    if ($accion === 'reactivar_departamento') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE departamentos SET activo = 1 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Departamento reactivado correctamente.');
        redirect(APP_URL . '/modules/catalogos/index.php?tab=departamentos');
    }

    if ($accion === 'eliminar_fisicamente_departamento') {
        $id = intval($_POST['id'] ?? 0);
        try {
            $db->prepare("DELETE FROM departamentos WHERE id = ?")->execute([$id]);
            setFlash('success', 'Departamento eliminado permanentemente.');
        } catch (Exception $e) {
            setFlash('error', 'No se puede eliminar el departamento porque tiene registros asociados.');
        }
        redirect(APP_URL . '/modules/catalogos/index.php?tab=departamentos');
    }

    if ($accion === 'eliminar_departamento') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE departamentos SET activo = 0 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Departamento desactivado.');
        redirect(APP_URL . '/modules/catalogos/index.php?tab=departamentos');
    }

    if ($accion === 'guardar_puesto') {
        $nombre = trim($_POST['nombre'] ?? '');
        $desc = trim($_POST['descripcion'] ?? '');
        $depto = intval($_POST['departamento_id'] ?? 0);
        $id = intval($_POST['id'] ?? 0);
        if ($id) {
            $db->prepare("UPDATE puestos SET nombre=?, descripcion=?, departamento_id=? WHERE id=?")->execute([$nombre, $desc, $depto ?: null, $id]);
            setFlash('success', 'Puesto actualizado.');
        } else {
            $db->prepare("INSERT INTO puestos (nombre, descripcion, departamento_id) VALUES (?,?,?)")->execute([$nombre, $desc, $depto ?: null]);
            setFlash('success', 'Puesto creado.');
        }
        redirect(APP_URL . '/modules/catalogos/index.php?tab=puestos');
    }

    if ($accion === 'eliminar_puesto') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE puestos SET activo = 0 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Puesto desactivado.');
        redirect(APP_URL . '/modules/catalogos/index.php?tab=puestos');
    }

    if ($accion === 'reactivar_puesto') {
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE puestos SET activo = 1 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Puesto reactivado.');
        redirect(APP_URL . '/modules/catalogos/index.php?tab=puestos');
    }

    if ($accion === 'eliminar_fisicamente_puesto') {
        $id = intval($_POST['id'] ?? 0);
        try {
            $db->prepare("DELETE FROM puestos WHERE id = ?")->execute([$id]);
            setFlash('success', 'Puesto eliminado permanentemente.');
        } catch (Exception $e) {
            setFlash('error', 'No se puede eliminar el puesto porque tiene registros asociados.');
        }
        redirect(APP_URL . '/modules/catalogos/index.php?tab=puestos');
    }
}

$departamentos = $db->query("SELECT * FROM departamentos ORDER BY activo DESC, nombre")->fetchAll();
$puestos = $db->query("SELECT p.*, d.nombre as dep_nombre FROM puestos p LEFT JOIN departamentos d ON p.departamento_id = d.id ORDER BY p.activo DESC, p.nombre")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'departamentos' ? 'active' : '' ?>" href="?tab=departamentos">
            <i class="bi bi-building me-1"></i>Departamentos
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'puestos' ? 'active' : '' ?>" href="?tab=puestos">
            <i class="bi bi-person-badge me-1"></i>Puestos
        </a>
    </li>
</ul>

<?php if ($tab === 'departamentos'): ?>
<!-- DEPARTAMENTOS -->
<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Departamento</div>
            <div class="card-body">
                <form method="POST">
                    <?php inputCSRF(); ?>
                    <input type="hidden" name="accion" value="guardar_departamento">
                    <input type="hidden" name="id" value="">
                    <div class="mb-3">
                        <label class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nombre" id="dep_nombre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" id="dep_desc" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" id="dep_btn">
                        <i class="bi bi-plus-circle me-1"></i>Agregar Departamento
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Departamentos registrados</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Nombre</th><th>Descripción</th><th>Estatus</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($departamentos as $d): ?>
                    <tr>
                        <td class="fw-semibold small"><?= limpiar($d['nombre']) ?></td>
                        <td class="small text-muted"><?= limpiar(mb_substr($d['descripcion'] ?? '', 0, 50)) ?></td>
                        <td><?= $d['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-secondary btn-sm" title="Editar" onclick="editarDep(<?= $d['id'] ?>, '<?= addslashes($d['nombre']) ?>', '<?= addslashes($d['descripcion'] ?? '') ?>')">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ($d['activo']): ?>
                                <form method="POST" class="d-inline">
                                    <?php inputCSRF(); ?>
                                    <input type="hidden" name="accion" value="eliminar_departamento">
                                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" title="Desactivar" data-confirm="¿Desactivar este departamento? Los puestos asociados seguirán existiendo pero no se podrán asignar a nuevos empleados.">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="d-inline">
                                    <?php inputCSRF(); ?>
                                    <input type="hidden" name="accion" value="reactivar_departamento">
                                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                    <button class="btn btn-outline-success btn-sm" title="Reactivar" data-confirm="¿Reactivar este departamento?">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <?php inputCSRF(); ?>
                                    <input type="hidden" name="accion" value="eliminar_fisicamente_departamento">
                                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" title="Eliminar permanentemente" data-confirm="¿Eliminar permanentemente este departamento? Esta acción no se puede deshacer.">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
function editarDep(id, nombre, desc) {
    document.querySelector('[name="id"]').value = id;
    document.getElementById('dep_nombre').value = nombre;
    document.getElementById('dep_desc').value = desc;
    document.getElementById('dep_btn').innerHTML = '<i class="bi bi-save me-1"></i>Guardar Cambios';
}
</script>

<?php else: ?>
<!-- PUESTOS -->
<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Puesto</div>
            <div class="card-body">
                <form method="POST">
                    <?php inputCSRF(); ?>
                    <input type="hidden" name="accion" value="guardar_puesto">
                    <input type="hidden" name="id" value="" id="puesto_id_field">
                    <div class="mb-3">
                        <label class="form-label">Departamento</label>
                        <select class="form-select" name="departamento_id" id="pu_depto">
                            <option value="">— Sin departamento —</option>
                            <?php foreach ($departamentos as $d): if (!$d['activo']) continue; ?>
                            <option value="<?= $d['id'] ?>"><?= limpiar($d['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre del Puesto <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nombre" id="pu_nombre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" id="pu_desc" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" id="pu_btn">
                        <i class="bi bi-plus-circle me-1"></i>Agregar Puesto
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Puestos registrados</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Puesto</th><th>Departamento</th><th>Estatus</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($puestos as $p): ?>
                    <tr>
                        <td class="fw-semibold small"><?= limpiar($p['nombre']) ?></td>
                        <td class="small text-muted"><?= limpiar($p['dep_nombre'] ?? '—') ?></td>
                        <td><?= $p['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-secondary btn-sm" title="Editar" onclick="editarPu(<?= $p['id'] ?>, '<?= addslashes($p['nombre']) ?>', '<?= addslashes($p['descripcion'] ?? '') ?>', <?= $p['departamento_id'] ?: 0 ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ($p['activo']): ?>
                                <form method="POST" class="d-inline">
                                    <?php inputCSRF(); ?>
                                    <input type="hidden" name="accion" value="eliminar_puesto">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" title="Desactivar" data-confirm="¿Desactivar este puesto?">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="d-inline">
                                    <?php inputCSRF(); ?>
                                    <input type="hidden" name="accion" value="reactivar_puesto">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="btn btn-outline-success btn-sm" title="Reactivar" data-confirm="¿Reactivar este puesto?">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <?php inputCSRF(); ?>
                                    <input type="hidden" name="accion" value="eliminar_fisicamente_puesto">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" title="Eliminar permanentemente" data-confirm="¿Eliminar permanentemente este puesto?">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
function editarPu(id, nombre, desc, deptoId) {
    document.getElementById('puesto_id_field').value = id;
    document.getElementById('pu_nombre').value = nombre;
    document.getElementById('pu_desc').value = desc;
    document.getElementById('pu_depto').value = deptoId;
    document.getElementById('pu_btn').innerHTML = '<i class="bi bi-save me-1"></i>Guardar Cambios';
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
