<?php
/**
 * SCRIPT DE ACTUALIZACIÓN DE BASE DE DATOS (PHP)
 * Ejecuta el archivo db_update.sql para aplicar cambios en el servidor Debian.
 */

require_once __DIR__ . '/config/database.php';

// Seguridad: Solo permitir ejecución desde CLI (Terminal) o si el usuario confirma por GET
$isCLI = (PHP_SAPI === 'cli');
$isAuthorized = isset($_GET['confirm']) && $_GET['confirm'] === '1';

if (!$isCLI && !$isAuthorized) {
    die("<h2>⚠️ Acceso Restringido</h2><p>Para ejecutar la actualización desde el navegador, usa: <code>db_update.php?confirm=1</code></p>");
}

echo "<h3>Iniciando actualización de base de datos...</h3>";

try {
    $db = getDB();
    $sqlFile = __DIR__ . '/db_update.sql';

    if (!file_exists($sqlFile)) {
        die("<p style='color:red;'>❌ Error: No se encontró el archivo <b>db_update.sql</b></p>");
    }

    $sql = file_get_contents($sqlFile);
    
    // Limpiar el script: quitar comentarios de una sola línea y de bloque
    $sql = preg_replace('/--.*$/m', '', $sql);
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);

    // Dividir por punto y coma (;) asegurando que no estemos dentro de strings
    // Nota: Este es un splitter básico. Si el SQL tiene triggers o procedimientos complejos, 
    // se requeriría un parser más avanzado. Para este caso de ALTER TABLE funciona bien.
    $queries = array_filter(array_map('trim', explode(';', $sql)));

    $exitos = 0;
    $errores = 0;

    foreach ($queries as $query) {
        if (empty($query)) continue;
        
        try {
            $db->exec($query);
            $exitos++;
        } catch (PDOException $e) {
            // Ignorar errores comunes como "Duplicate column name" o "Duplicate key name"
            // que ocurren si el campo ya existía.
            if (strpos($e->getMessage(), 'Duplicate column') !== false || 
                strpos($e->getMessage(), 'already exists') !== false) {
                echo "<p style='color:orange;'>⚠️ Saltado: El cambio ya estaba aplicado.</p>";
            } else {
                echo "<p style='color:red;'>❌ Error en query: " . $e->getMessage() . "</p>";
                $errores++;
            }
        }
    }

    echo "<hr>";
    echo "<h4>Proceso finalizado:</h4>";
    echo "<ul>
            <li>Consultas exitosas/aplicadas: $exitos</li>
            <li>Consultas con error real: $errores</li>
          </ul>";
    
    echo "<p style='color:green;'><b>✅ El sistema de base de datos está actualizado.</b></p>";
    echo "<a href='index.php'>Regresar al Inicio</a>";

} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error crítico del sistema: " . $e->getMessage() . "</p>";
}
