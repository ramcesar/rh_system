<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Contratar Aspirante';

$id = intval($_GET['id'] ?? 0);
$db = getDB();
$persona = $db->prepare("SELECT * FROM personas WHERE id = ? AND estatus = 'aspirante'");
$persona->execute([$id]);
$persona = $persona->fetch();

if (!$persona) {
    setFlash('error', 'Aspirante no encontrado.');
    redirect(APP_URL . '/modules/aspirantes/index.php');
}

$departamentos = getDepartamentos();
$puestos = getPuestos();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $fecha_ingreso = $_POST['fecha_ingreso'] ?? '';
    if (empty($fecha_ingreso)) $errors[] = 'La fecha de ingreso es obligatoria.';

    if (empty($errors)) {
        // Cambiar estatus
        $db->prepare("UPDATE personas SET estatus = 'activo' WHERE id = ?")->execute([$id]);

        // Crear historial laboral
        $stmt = $db->prepare("INSERT INTO historial_laboral (persona_id, departamento_id, puesto_id, tipo_contrato, salario, fecha_ingreso, activo) VALUES (?,?,?,?,?,?,1)");
        $stmt->execute([
            $id,
            $_POST['departamento_id'] ?: null,
            $_POST['puesto_id'] ?: null,
            $_POST['tipo_contrato'] ?: null,
            $_POST['salario'] ?: null,
            $fecha_ingreso,
        ]);

        registrarLog('contratar', "Aspirante ID $id contratado como empleado");
        setFlash('success', nombreCompleto($persona) . ' ha sido contratado como empleado activo.');
        redirect(APP_URL . '/modules/empleados/ver.php?id=' . $id);
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-success text-white">
                <i class="bi bi-person-check me-2"></i>Contratar Aspirante como Empleado
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>Aspirante:</strong> <?= limpiar(nombreCompleto($persona)) ?>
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
                                <option value="">— Selecciona departamento —</option>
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
                                <input type="number" class="form-control" name="salario" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha de Ingreso <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="fecha_ingreso" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4 justify-content-end">
                        <a href="<?= APP_URL ?>/modules/aspirantes/ver.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-lg me-1"></i>Confirmar Contratación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
