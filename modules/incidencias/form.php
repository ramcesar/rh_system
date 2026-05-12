<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$id = intval($_GET['id'] ?? 0);
$persona_id = intval($_GET['persona_id'] ?? 0);
$db = getDB();
$incidencia = [];
$esEdicion = $id > 0;

if ($esEdicion) {
    $stmt = $db->prepare("SELECT * FROM incidencias WHERE id = ?");
    $stmt->execute([$id]);
    $incidencia = $stmt->fetch();
    if (!$incidencia) { setFlash('error', 'Incidencia no encontrada.'); redirect(APP_URL . '/modules/incidencias/index.php'); }
    $persona_id = $incidencia['persona_id'];
}

// Obtener persona
$stmtP = $db->prepare("SELECT * FROM personas WHERE id = ?");
$stmtP->execute([$persona_id]);
$persona = $stmtP->fetch();

// Si no hay persona definida, mostrar selector
$personas = [];
if (!$persona) {
    $personas = $db->query("SELECT id, nombre, apellido_paterno, apellido_materno FROM personas ORDER BY apellido_paterno, nombre")->fetchAll();
}

$pageTitle = $esEdicion ? 'Editar Incidencia' : 'Nueva Incidencia';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $pid = intval($_POST['persona_id'] ?? $persona_id);
    $fecha = $_POST['fecha_evento'] ?? '';
    $desc = trim($_POST['descripcion'] ?? '');
    if (empty($pid)) $errors[] = 'Selecciona un empleado.';
    if (empty($fecha)) $errors[] = 'La fecha es obligatoria.';
    if (empty($desc)) $errors[] = 'La descripción es obligatoria.';

    if (empty($errors)) {
        $usuario = getUsuarioActual();
        if ($esEdicion) {
            $db->prepare("UPDATE incidencias SET fecha_evento=?, descripcion=? WHERE id=?")->execute([$fecha, $desc, $id]);
        } else {
            $db->prepare("INSERT INTO incidencias (persona_id, fecha_evento, descripcion, registrado_por) VALUES (?,?,?,?)")->execute([$pid, $fecha, $desc, $usuario['id']]);
        }
        registrarLog($esEdicion ? 'editar_incidencia' : 'crear_incidencia', "Incidencia para persona ID: $pid");
        setFlash('success', 'Incidencia ' . ($esEdicion ? 'actualizada' : 'registrada') . ' correctamente.');
        $stmtP2 = $db->prepare("SELECT estatus FROM personas WHERE id = ?");
        $stmtP2->execute([$pid]);
        $pE = $stmtP2->fetch();
        $modulo = ($pE['estatus'] ?? '') === 'activo' ? 'empleados' : (($pE['estatus'] ?? '') === 'baja' ? 'bajas' : 'aspirantes');
        redirect(APP_URL . "/modules/$modulo/ver.php?id=$pid#incidencias");
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-journal-plus me-2"></i><?= $pageTitle ?></div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $e) echo "<div>$e</div>"; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?php inputCSRF(); ?>
                    <?php if (!$persona): ?>
                    <div class="mb-3">
                        <label class="form-label">Empleado <span class="text-danger">*</span></label>
                        <select class="form-select" name="persona_id" required>
                            <option value="">— Selecciona —</option>
                            <?php foreach ($personas as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= limpiar($p['nombre'] . ' ' . $p['apellido_paterno'] . ' ' . ($p['apellido_materno'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="persona_id" value="<?= $persona_id ?>">
                    <div class="alert alert-light mb-3"><strong>Empleado:</strong> <?= limpiar(nombreCompleto($persona)) ?></div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Fecha del Evento <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="fecha_evento" value="<?= limpiar($incidencia['fecha_evento'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Descripción de la Incidencia <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="descripcion" rows="5" placeholder="Describe detalladamente lo ocurrido..." required><?= limpiar($incidencia['descripcion'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-check-lg me-1"></i><?= $esEdicion ? 'Guardar Cambios' : 'Registrar Incidencia' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
