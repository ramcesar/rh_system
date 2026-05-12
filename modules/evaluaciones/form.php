<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$db = getDB();

$persona_id = intval($_GET['persona_id'] ?? 0);
$id = intval($_GET['id'] ?? 0);
$esEdicion = $id > 0;

if (!$persona_id) {
    setFlash('error', 'Persona no especificada.');
    redirect(APP_URL . '/index.php');
}

$evaluacion = [];
if ($esEdicion) {
    $stmt = $db->prepare("SELECT * FROM evaluaciones WHERE id = ? AND persona_id = ?");
    $stmt->execute([$id, $persona_id]);
    $evaluacion = $stmt->fetch();
    if (!$evaluacion) {
        setFlash('error', 'Evaluación no encontrada.');
        redirect(APP_URL . "/modules/empleados/ver.php?id=$persona_id");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');

    $tipo = $_POST['tipo'] ?? 'psicometrico';
    $nombre_examen = trim($_POST['nombre_examen'] ?? '');
    $fecha_evaluacion = $_POST['fecha_evaluacion'] ?? date('Y-m-d');
    $resultado_puntaje = $_POST['resultado_puntaje'] !== '' ? floatval($_POST['resultado_puntaje']) : null;
    $resultado_descripcion = trim($_POST['resultado_descripcion'] ?? '');
    $usuario_actual = getUsuarioActual();

    $errors = [];
    if (empty($nombre_examen)) $errors[] = 'El nombre del examen es obligatorio.';
    if (empty($fecha_evaluacion)) $errors[] = 'La fecha de evaluación es obligatoria.';

    if (empty($errors)) {
        if ($esEdicion) {
            $stmt = $db->prepare("UPDATE evaluaciones SET tipo=?, nombre_examen=?, fecha_evaluacion=?, resultado_puntaje=?, resultado_descripcion=? WHERE id=?");
            $stmt->execute([$tipo, $nombre_examen, $fecha_evaluacion, $resultado_puntaje, $resultado_descripcion, $id]);
            registrarLog('editar_evaluacion', "Editó evaluación ID $id para persona ID $persona_id");
            setFlash('success', 'Evaluación actualizada correctamente.');
        } else {
            $stmt = $db->prepare("INSERT INTO evaluaciones (persona_id, tipo, nombre_examen, fecha_evaluacion, resultado_puntaje, resultado_descripcion, registrado_por) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$persona_id, $tipo, $nombre_examen, $fecha_evaluacion, $resultado_puntaje, $resultado_descripcion, $usuario_actual['id']]);
            registrarLog('crear_evaluacion', "Registró evaluación para persona ID $persona_id");
            setFlash('success', 'Evaluación registrada correctamente.');
        }
        redirect(APP_URL . "/modules/empleados/ver.php?id=$persona_id#evaluaciones");
    }
}

$pageTitle = ($esEdicion ? 'Editar' : 'Nueva') . ' Evaluación';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-clipboard-check me-2"></i><?= $pageTitle ?></h4>
    <a href="<?= APP_URL ?>/modules/empleados/ver.php?id=<?= $persona_id ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Regresar al Expediente
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <form method="POST">
            <?php inputCSRF(); ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tipo de Evaluación</label>
                    <select name="tipo" class="form-select">
                        <?php foreach (['psicometrico'=>'Psicometría','tecnico'=>'Técnico','aptitud'=>'Aptitud','personalidad'=>'Personalidad','otro'=>'Otro'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= ($evaluacion['tipo'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Nombre del Examen <span class="text-danger">*</span></label>
                    <input type="text" name="nombre_examen" class="form-control" value="<?= limpiar($evaluacion['nombre_examen'] ?? '') ?>" placeholder="Ej. Test de Cleaver, Examen Técnico PHP, etc." required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Fecha de Aplicación <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_evaluacion" class="form-control" value="<?= $evaluacion['fecha_evaluacion'] ?? date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Puntaje / Score (%)</label>
                    <input type="number" name="resultado_puntaje" class="form-control" step="0.1" min="0" max="100" value="<?= $evaluacion['resultado_puntaje'] ?? '' ?>" placeholder="0.0 - 100">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Resumen de Resultados / Conclusión</label>
                    <textarea name="resultado_descripcion" class="form-control" rows="4" placeholder="Escribe un breve resumen de los resultados o la conclusión de la evaluación..."><?= limpiar($evaluacion['resultado_descripcion'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary px-4 rounded-pill">
                    <i class="bi bi-save me-1"></i> Guardar Evaluación
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>