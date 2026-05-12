<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
verificarSesion();
$id = intval($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM personas WHERE id = ? AND estatus = 'aspirante'");
$stmt->execute([$id]);
$p = $stmt->fetch();
if ($p) {
    $db->prepare("DELETE FROM personas WHERE id = ?")->execute([$id]);
    registrarLog('eliminar_persona', "Eliminó aspirante ID: $id - " . nombreCompleto($p));
    setFlash('success', 'Aspirante eliminado.');
} else {
    setFlash('error', 'No encontrado.');
}
redirect(APP_URL . '/modules/aspirantes/index.php');
