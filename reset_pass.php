<?php
/**
 * SCRIPT DE EMERGENCIA PARA RESETEO DE USUARIO
 * Autorizado por: Julio
 * Este script actualiza o crea el usuario administrador solicitado.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

try {
    $db = getDB();
    $email = 'julio.ramos@gnsys.mx';
    $password = 'S1st3m4s';
    $nombre = 'Julio Ramos';
    $hash = password_hash($password, PASSWORD_BCRYPT);

    // Verificar si el usuario ya existe
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        // Actualizar contraseña, nombre y foto si ya existe
        $stmt = $db->prepare("UPDATE usuarios SET password = ?, nombre = ?, activo = 1, foto = NULL WHERE email = ?");
        $stmt->execute([$hash, $nombre, $email]);
        echo "<h3>✅ Usuario actualizado con éxito.</h3>";
    } else {
        // Crear nuevo usuario si no existe
        $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password, activo, foto) VALUES (?, ?, ?, 1, NULL)");
        $stmt->execute([$nombre, $email, $hash]);
        echo "<h3>✅ Usuario creado con éxito.</h3>";
    }

    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Password:</strong> $password</p>";
    echo "<hr>";
    echo "<p style='color:red;'><strong>IMPORTANTE:</strong> Por seguridad, elimina este archivo (<code>reset_pass.php</code>) inmediatamente después de loguearte.</p>";
    echo "<a href='auth/login.php'>Ir al Inicio de Sesión</a>";

} catch (Exception $e) {
    echo "<h3>❌ Error:</h3>" . $e->getMessage();
}
