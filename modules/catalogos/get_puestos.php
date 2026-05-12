<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
verificarSesion();
header('Content-Type: application/json');
$departamento_id = intval($_GET['departamento_id'] ?? 0);
$puestos = getPuestos($departamento_id ?: null);
echo json_encode($puestos);
