<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
verificarSesion();
$id = intval($_GET['id'] ?? 0);
$persona_id = intval($_GET['persona_id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM documentos WHERE id = ?");
$stmt->execute([$id]);
$doc = $stmt->fetch();
if ($doc) {
    $rutaFisica = __DIR__ . '/../../' . $doc['ruta'];
    if (file_exists($rutaFisica)) unlink($rutaFisica);
    $db->prepare("DELETE FROM documentos WHERE id = ?")->execute([$id]);
    registrarLog('eliminar_documento', "Eliminó documento ID: $id");
    setFlash('success', 'Documento eliminado.');
} else {
    setFlash('error', 'Documento no encontrado.');
}
// Regresar al expediente
if ($persona_id) {
    $stmt2 = $db->prepare("SELECT estatus FROM personas WHERE id = ?");
    $stmt2->execute([$persona_id]);
    $p = $stmt2->fetch();
    $modulo = ($p['estatus'] ?? '') === 'activo' ? 'empleados' : (($p['estatus'] ?? '') === 'baja' ? 'bajas' : 'aspirantes');
    redirect(APP_URL . "/modules/$modulo/ver.php?id=$persona_id");
}
redirect(APP_URL . '/modules/documentos/index.php');
