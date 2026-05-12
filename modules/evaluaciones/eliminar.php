<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$db = getDB();

$id = intval($_GET['id'] ?? 0);
$persona_id = intval($_GET['persona_id'] ?? 0);

if ($id && $persona_id) {
    $stmt = $db->prepare("DELETE FROM evaluaciones WHERE id = ? AND persona_id = ?");
    if ($stmt->execute([$id, $persona_id])) {
        registrarLog('eliminar_evaluacion', "Eliminó evaluación ID $id para persona ID $persona_id");
        setFlash('success', 'Evaluación eliminada correctamente.');
    } else {
        setFlash('error', 'No se pudo eliminar la evaluación.');
    }
}

redirect(APP_URL . "/modules/empleados/ver.php?id=$persona_id#evaluaciones");
