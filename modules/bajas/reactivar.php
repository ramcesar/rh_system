<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Reactivar Empleado';

$id = intval($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM personas WHERE id = ? AND estatus = 'baja'");
$stmt->execute([$id]);
$persona = $stmt->fetch();

if (!$persona) {
    setFlash('error', 'Empleado no encontrado o no está en baja.');
    redirect(APP_URL . '/modules/bajas/index.php');
}

$departamentos = getDepartamentos();
$puestos = getPuestos();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $fecha_ingreso = $_POST['fecha_ingreso'] ?? '';
    if (empty($fecha_ingreso)) $errors[] = 'La fecha de reingreso es obligatoria.';

    if (empty($errors)) {
        // Cambiar estatus a activo
        $db->prepare("UPDATE personas SET estatus = 'activo' WHERE id = ?")->execute([$id]);

        // Nuevo registro de historial laboral (reingreso)
        $stmt2 = $db->prepare("INSERT INTO historial_laboral (persona_id, departamento_id, puesto_id, tipo_contrato, salario, fecha_ingreso, activo) VALUES (?,?,?,?,?,?,1)");
        $stmt2->execute([
            $id,
            $_POST['departamento_id'] ?: null,
            $_POST['puesto_id'] ?: null,
            $_POST['tipo_contrato'] ?: null,
            $_POST['salario'] ?: null,
            $fecha_ingreso,
        ]);

        registrarLog('reactivar_empleado', "Reactivación de empleado ID: $id");
        setFlash('success', nombreCompleto($persona) . ' ha sido reactivado como empleado activo (reingreso).');
        redirect(APP_URL . '/modules/empleados/ver.php?id=' . $id);
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <i class="bi bi-person-check me-2"></i>Reactivar Empleado (Reingreso)
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>Empleado:</strong> <?= limpiar(nombreCompleto($persona)) ?><br>
                    Se creará un nuevo registro en el historial laboral con su nueva fecha de ingreso.
                </div>
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $e) echo "<div>$e</div>"; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?php inputCSRF(); ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Departamento</label>
                            <select class="form-select" name="departamento_id" id="departamento_id">
                                <option value="">— Selecciona —</option>
                                <?php foreach ($departamentos as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= limpiar($d['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Puesto</label>
                            <select class="form-select" name="puesto_id" id="puesto_id">
                                <option value="">— Selecciona —</option>
                                <?php foreach ($puestos as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= limpiar($p['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tipo de Contrato</label>
                            <select class="form-select" name="tipo_contrato">
                                <option value="">— Selecciona —</option>
                                <option value="indefinido">Indefinido</option>
                                <option value="temporal">Temporal</option>
                                <option value="honorarios">Honorarios</option>
                                <option value="practicas">Prácticas</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Salario</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="salario" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha de Reingreso <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="fecha_ingreso" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4 justify-content-end">
                        <a href="<?= APP_URL ?>/modules/bajas/index.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Confirmar Reingreso</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
