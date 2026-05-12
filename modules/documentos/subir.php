<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Subir Documento';

$db = getDB();
$persona_id = intval($_GET['persona_id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM personas WHERE id = ?");
$stmt->execute([$persona_id]);
$persona = $stmt->fetch();

if (!$persona) {
    setFlash('error', 'Persona no encontrada.');
    redirect(APP_URL . '/index.php');
}

$categorias = getCategoriasDocumentos();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    if (empty($_FILES['archivo']['name'])) {
        $errors[] = 'Debes seleccionar un archivo.';
    } else {
        $resultado = subirDocumento($_FILES['archivo'], $persona_id);
        if (isset($resultado['error'])) {
            $errors[] = $resultado['error'];
        } else {
            $usuario = getUsuarioActual();
            $stmt2 = $db->prepare("INSERT INTO documentos (persona_id, categoria_id, nombre_original, nombre_archivo, ruta, tipo_mime, tamanio, descripcion, subido_por) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt2->execute([
                $persona_id,
                $_POST['categoria_id'] ?: null,
                $resultado['nombre_original'],
                $resultado['nombre_archivo'],
                $resultado['ruta'],
                $resultado['tipo_mime'],
                $resultado['tamanio'],
                trim($_POST['descripcion'] ?? ''),
                $usuario['id'],
            ]);
            registrarLog('subir_documento', "Subió documento para persona ID: $persona_id");
            setFlash('success', 'Documento subido correctamente.');
            $modulo = $persona['estatus'] === 'activo' ? 'empleados' : ($persona['estatus'] === 'baja' ? 'bajas' : 'aspirantes');
            redirect(APP_URL . "/modules/$modulo/ver.php?id=$persona_id#docs");
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-upload me-2"></i>Subir Documento — <?= limpiar(nombreCompleto($persona)) ?></div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $e) echo "<div>$e</div>"; ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <?php inputCSRF(); ?>
                    <div class="mb-3">
                        <label class="form-label">Categoría del Documento</label>
                        <select class="form-select" name="categoria_id">
                            <option value="">— Sin categoría —</option>
                            <?php foreach ($categorias as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= limpiar($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Archivo <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">Formatos: PDF, JPG, PNG. Tamaño máximo: 5MB</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Descripción / Notas</label>
                        <input type="text" class="form-control" name="descripcion" placeholder="Ej: Credencial vigente, Acta apostillada...">
                    </div>
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Subir Documento</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
