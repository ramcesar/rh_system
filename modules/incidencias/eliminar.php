<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
verificarSesion();
$id = intval($_GET['id'] ?? 0);
$persona_id = intval($_GET['persona_id'] ?? 0);
$db = getDB();
$db->prepare("DELETE FROM incidencias WHERE id = ?")->execute([$id]);
registrarLog('eliminar_incidencia', "Eliminó incidencia ID: $id");
setFlash('success', 'Incidencia eliminada.');
if ($persona_id) {
    $stmt = $db->prepare("SELECT estatus FROM personas WHERE id = ?");
    $stmt->execute([$persona_id]);
    $p = $stmt->fetch();
    $modulo = ($p['estatus'] ?? '') === 'activo' ? 'empleados' : (($p['estatus'] ?? '') === 'baja' ? 'bajas' : 'aspirantes');
    redirect(APP_URL . "/modules/$modulo/ver.php?id=$persona_id#incidencias");
}
redirect(APP_URL . '/modules/incidencias/index.php');
