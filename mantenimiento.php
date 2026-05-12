<?php
/**
 * SCRIPT DE MANTENIMIENTO INTEGRAL - RH SYSTEM
 * Este script realiza:
 * 1. Limpieza de departamentos duplicados.
 * 2. Limpieza de puestos duplicados.
 * 3. Limpieza de categorías de documentos duplicadas.
 * 4. Activación masiva de catálogos (activo = 1).
 * 5. Actualización de la tabla usuarios para soportar fotos.
 */

require_once __DIR__ . '/config/database.php';

try {
    $db = getDB();
    echo "<h2>🛠️ Iniciando mantenimiento del sistema...</h2>";
    echo "<ul>";

    // 1. Limpieza de Departamentos
    $sqlDept = "DELETE d1 FROM departamentos d1
                INNER JOIN departamentos d2 
                WHERE d1.id > d2.id AND d1.nombre = d2.nombre";
    $db->exec($sqlDept);
    $db->exec("UPDATE departamentos SET activo = 1");
    echo "<li>✅ Departamentos duplicados eliminados y activados.</li>";

    // 2. Limpieza de Puestos
    $sqlPuestos = "DELETE p1 FROM puestos p1
                   INNER JOIN puestos p2 
                   WHERE p1.id > p2.id AND p1.nombre = p2.nombre AND p1.departamento_id = p2.departamento_id";
    $db->exec($sqlPuestos);
    $db->exec("UPDATE puestos SET activo = 1");
    echo "<li>✅ Puestos duplicados eliminados y activados.</li>";

    // 3. Limpieza de Categorías de Documentos
    $sqlCats = "DELETE c1 FROM categorias_documentos c1
                INNER JOIN categorias_documentos c2 
                WHERE c1.id > c2.id AND c1.nombre = c2.nombre";
    $db->exec($sqlCats);
    $db->exec("UPDATE categorias_documentos SET activo = 1");
    echo "<li>✅ Categorías de documentos duplicadas eliminadas y activadas.</li>";

    // 4. Actualización de tabla Usuarios (Foto y Seguridad)
    try {
        // Columna foto
        $checkFoto = $db->query("SHOW COLUMNS FROM usuarios LIKE 'foto'");
        if ($checkFoto->rowCount() == 0) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN foto VARCHAR(255) DEFAULT NULL AFTER password");
            echo "<li>✅ Columna 'foto' agregada.</li>";
        }

        // Columna autorizado
        $checkAuth = $db->query("SHOW COLUMNS FROM usuarios LIKE 'autorizado'");
        if ($checkAuth->rowCount() == 0) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN autorizado TINYINT(1) DEFAULT 0 AFTER activo");
            $db->exec("UPDATE usuarios SET autorizado = 1"); // Los actuales ya están autorizados
            echo "<li>✅ Columna 'autorizado' agregada.</li>";
        }

        // Columnas para recuperación de contraseña
        $checkToken = $db->query("SHOW COLUMNS FROM usuarios LIKE 'token_recuperacion'");
        if ($checkToken->rowCount() == 0) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN token_recuperacion VARCHAR(100) DEFAULT NULL, ADD COLUMN token_expira DATETIME DEFAULT NULL");
            echo "<li>✅ Columnas para recuperación de contraseña agregadas.</li>";
        }

        // Columna session_id para control de sesión única
        $checkSession = $db->query("SHOW COLUMNS FROM usuarios LIKE 'session_id'");
        if ($checkSession->rowCount() == 0) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN session_id VARCHAR(255) DEFAULT NULL");
            echo "<li>✅ Columna 'session_id' agregada para control de sesión única.</li>";
        }
    } catch (Exception $e) {
        echo "<li>❌ Error al actualizar tabla usuarios: " . $e->getMessage() . "</li>";
    }

    echo "</ul>";
    echo "<h3 style='color: green;'>✅ ¡Mantenimiento completado con éxito!</h3>";
    echo "<p>Ya puedes cerrar esta ventana y volver al sistema.</p>";
    echo "<hr>";
    echo "<p style='color: red;'><strong>RECOMENDACIÓN:</strong> Por seguridad, elimina este archivo (<code>mantenimiento.php</code>) después de usarlo.</p>";
    echo "<a href='index.php'>Volver al Panel Principal</a>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error fatal durante el mantenimiento:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
}
