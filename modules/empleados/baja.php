<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Dar de Baja';

$id = intval($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM personas WHERE id = ? AND estatus = 'activo'");
$stmt->execute([$id]);
$persona = $stmt->fetch();

if (!$persona) {
    setFlash('error', 'Empleado no encontrado o no está activo.');
    redirect(APP_URL . '/modules/empleados/index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $fecha_baja = $_POST['fecha_baja'] ?? '';
    $motivo = trim($_POST['motivo_baja'] ?? '');
    if (empty($fecha_baja)) $errors[] = 'La fecha de baja es obligatoria.';
    if (empty($motivo)) $errors[] = 'El motivo de baja es obligatorio.';

    if (empty($errors)) {
        // Actualizar estatus
        $db->prepare("UPDATE personas SET estatus = 'baja' WHERE id = ?")->execute([$id]);
        // Cerrar historial activo
        $db->prepare("UPDATE historial_laboral SET fecha_baja = ?, motivo_baja = ?, activo = 0 WHERE persona_id = ? AND activo = 1")
            ->execute([$fecha_baja, $motivo, $id]);

        registrarLog('baja_empleado', "Baja del empleado ID: $id - Motivo: $motivo");
        setFlash('success', nombreCompleto($persona) . ' ha sido dado de baja.');
        redirect(APP_URL . '/modules/bajas/index.php');
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <i class="bi bi-person-x me-2"></i>Dar de Baja a Empleado
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <strong>Empleado:</strong> <?= limpiar(nombreCompleto($persona)) ?><br>
                    Esta acción cambiará su estatus a <strong>Baja</strong>. Podrá ser reactivado en el futuro.
                </div>
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $e) echo "<div>$e</div>"; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?php inputCSRF(); ?>
                    <div class="mb-3">
                        <label class="form-label">Fecha de Baja <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="fecha_baja" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Motivo de Baja <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="motivo_baja" rows="4" placeholder="Describe el motivo de la baja..." required><?= limpiar($_POST['motivo_baja'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="<?= APP_URL ?>/modules/empleados/ver.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-check-lg me-1"></i>Confirmar Baja</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
