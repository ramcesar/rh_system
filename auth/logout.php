<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
iniciarSesionSegura();
registrarLog('logout', 'Cierre de sesión');
session_unset();
session_destroy();
header('Location: ' . APP_URL . '/auth/login.php');
exit;
