<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
verificarSesion();
$id = intval($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM personas WHERE id = ? AND estatus = 'baja'");
$stmt->execute([$id]);
$persona = $stmt->fetch();
if (!$persona) {
    setFlash('error', 'Empleado no encontrado o no está en baja.');
    redirect(APP_URL . '/modules/bajas/index.php');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $motivo = trim($_POST['motivo'] ?? '');
    if ($motivo === '') $errors[] = 'Debes indicar un motivo de eliminación.';
    if (empty($errors)) {
        $docsStmt = $db->prepare("SELECT ruta FROM documentos WHERE persona_id = ?");
        $docsStmt->execute([$id]);
        $docs = $docsStmt->fetchAll();
        foreach ($docs as $d) {
            $rutaFisica = __DIR__ . '/../../' . $d['ruta'];
            if (is_file($rutaFisica)) @unlink($rutaFisica);
        }
        if (!empty($persona['foto'])) {
            $rutaFoto = __DIR__ . '/../../' . $persona['foto'];
            if (is_file($rutaFoto)) @unlink($rutaFoto);
        }
        $db->prepare("DELETE FROM personas WHERE id = ?")->execute([$id]);
        registrarLog('eliminar_empleado_definitivo', "Empleado ID: $id eliminado permanentemente. Motivo: $motivo");
        setFlash('success', 'Empleado eliminado permanentemente.');
        redirect(APP_URL . '/modules/bajas/index.php');
    }
}
include __DIR__ . '/../../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <i class="bi bi-trash me-2"></i>Eliminar permanentemente
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <div><strong>Empleado:</strong> <?= limpiar(nombreCompleto($persona)) ?></div>
                    <div>Esta acción eliminará definitivamente al empleado y sus registros relacionados.</div>
                </div>
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $e) echo "<div>$e</div>"; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <?php inputCSRF(); ?>
                    <div class="mb-3">
                        <label class="form-label">Motivo de eliminación <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="motivo" rows="4" placeholder="Describe el motivo..." required><?= limpiar($_POST['motivo'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="<?= APP_URL ?>/modules/bajas/index.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-check2-circle me-1"></i>Eliminar definitivamente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <?php if ($persona['foto']): ?>
                        <img src="<?= APP_URL ?>/<?= limpiar($persona['foto']) ?>" class="foto-empleado" alt="">
                    <?php else: ?>
                        <div class="foto-placeholder" style="background:#6c757d"><?= strtoupper(substr($persona['nombre'],0,1) . substr($persona['apellido_paterno'],0,1)) ?></div>
                    <?php endif; ?>
                    <div>
                        <div class="fw-semibold"><?= limpiar(nombreCompleto($persona)) ?></div>
                        <?= badgeEstatus('baja') ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
