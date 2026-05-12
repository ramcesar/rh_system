<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
verificarSesion();

$tipo = $_GET['tipo'] ?? 'activos';
$formato = $_GET['formato'] ?? 'html';
$db = getDB();
$fecha = date('d/m/Y H:i');
$fechaArchivo = date('Y-m-d');

// ============================================================
// CONSULTAS SEGÚN TIPO
// ============================================================
switch ($tipo) {
    case 'activos':
        $titulo = 'Empleados Activos';
        $rows = $db->query("
            SELECT p.nombre, p.apellido_paterno, p.apellido_materno, p.curp, p.rfc, p.fecha_nacimiento, p.genero, p.estado_civil,
                p.telefono, p.celular, p.email, p.calle, p.colonia, p.municipio, p.estado,
                p.contacto_emergencia_nombre, p.contacto_emergencia_telefono,
                hl.fecha_ingreso, hl.salario, hl.tipo_contrato, d.nombre as departamento, pu.nombre as puesto
            FROM personas p
            LEFT JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 1
            LEFT JOIN departamentos d ON hl.departamento_id = d.id
            LEFT JOIN puestos pu ON hl.puesto_id = pu.id
            WHERE p.estatus = 'activo'
            ORDER BY p.apellido_paterno, p.nombre
        ")->fetchAll();
        $columnas = ['Nombre', 'Ap. Paterno', 'Ap. Materno', 'CURP', 'RFC', 'F. Nacimiento', 'Género', 'Estado Civil', 'Teléfono', 'Celular', 'Email', 'Departamento', 'Puesto', 'Tipo Contrato', 'Salario', 'F. Ingreso'];
        $campos = ['nombre', 'apellido_paterno', 'apellido_materno', 'curp', 'rfc', 'fecha_nacimiento', 'genero', 'estado_civil', 'telefono', 'celular', 'email', 'departamento', 'puesto', 'tipo_contrato', 'salario', 'fecha_ingreso'];
        break;
    case 'aspirantes':
        $titulo = 'Aspirantes';
        $rows = $db->query("SELECT * FROM personas WHERE estatus = 'aspirante' ORDER BY apellido_paterno, nombre")->fetchAll();
        $columnas = ['Nombre', 'Ap. Paterno', 'Ap. Materno', 'CURP', 'RFC', 'Teléfono', 'Email', 'Fecha Registro'];
        $campos = ['nombre', 'apellido_paterno', 'apellido_materno', 'curp', 'rfc', 'telefono', 'email', 'created_at'];
        break;
    case 'bajas':
        $titulo = 'Empleados con Baja';
        $rows = $db->query("
            SELECT p.nombre, p.apellido_paterno, p.apellido_materno, p.curp, p.rfc,
                hl.fecha_ingreso, hl.fecha_baja, hl.motivo_baja, d.nombre as departamento, pu.nombre as puesto
            FROM personas p
            LEFT JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 0 AND hl.fecha_baja IS NOT NULL
            LEFT JOIN departamentos d ON hl.departamento_id = d.id
            LEFT JOIN puestos pu ON hl.puesto_id = pu.id
            WHERE p.estatus = 'baja'
            GROUP BY p.id ORDER BY hl.fecha_baja DESC
        ")->fetchAll();
        $columnas = ['Nombre', 'Ap. Paterno', 'Ap. Materno', 'CURP', 'Departamento', 'Puesto', 'F. Ingreso', 'F. Baja', 'Motivo de Baja'];
        $campos = ['nombre', 'apellido_paterno', 'apellido_materno', 'curp', 'departamento', 'puesto', 'fecha_ingreso', 'fecha_baja', 'motivo_baja'];
        break;
    case 'incidencias':
        $titulo = 'Incidencias';
        $rows = $db->query("
            SELECT p.nombre, p.apellido_paterno, p.estatus, i.fecha_evento, i.descripcion, u.nombre as registrado_por
            FROM incidencias i
            JOIN personas p ON i.persona_id = p.id
            LEFT JOIN usuarios u ON i.registrado_por = u.id
            ORDER BY i.fecha_evento DESC
        ")->fetchAll();
        $columnas = ['Nombre', 'Ap. Paterno', 'Estatus', 'Fecha Evento', 'Descripción', 'Registrado por'];
        $campos = ['nombre', 'apellido_paterno', 'estatus', 'fecha_evento', 'descripcion', 'registrado_por'];
        break;
    case 'evaluaciones':
        $titulo = 'Resultados de Evaluaciones';
        $rows = $db->query("
            SELECT p.nombre, p.apellido_paterno, p.estatus, e.tipo, e.nombre_examen, e.fecha_evaluacion, e.resultado_puntaje, e.resultado_descripcion, u.nombre as registrado_por
            FROM evaluaciones e
            JOIN personas p ON e.persona_id = p.id
            LEFT JOIN usuarios u ON e.registrado_por = u.id
            ORDER BY e.fecha_evaluacion DESC
        ")->fetchAll();
        $columnas = ['Nombre', 'Ap. Paterno', 'Estatus', 'Tipo', 'Examen', 'Fecha', 'Puntaje', 'Descripción', 'Registrado por'];
        $campos = ['nombre', 'apellido_paterno', 'estatus', 'tipo', 'nombre_examen', 'fecha_evaluacion', 'resultado_puntaje', 'resultado_descripcion', 'registrado_por'];
        break;
    default: // todos
        $titulo = 'Directorio Completo';
        $rows = $db->query("SELECT nombre, apellido_paterno, apellido_materno, curp, rfc, telefono, celular, email, estatus, created_at FROM personas ORDER BY apellido_paterno, nombre")->fetchAll();
        $columnas = ['Nombre', 'Ap. Paterno', 'Ap. Materno', 'CURP', 'RFC', 'Teléfono', 'Email', 'Estatus', 'Registro'];
        $campos = ['nombre', 'apellido_paterno', 'apellido_materno', 'curp', 'rfc', 'telefono', 'email', 'estatus', 'created_at'];
}

registrarLog('reporte', "Generó reporte: $titulo (formato: $formato)");

// ============================================================
// CSV
// ============================================================
if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_' . $tipo . '_' . $fechaArchivo . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out, $columnas);
    foreach ($rows as $row) {
        $linea = [];
        foreach ($campos as $campo) {
            $val = $row[$campo] ?? '';
            // Formatear fechas
            if (in_array($campo, ['fecha_nacimiento', 'fecha_ingreso', 'fecha_baja', 'fecha_evento', 'fecha_evaluacion'])) {
                $val = $val ? formatearFecha($val) : '';
            }
            if ($campo === 'created_at') $val = $val ? formatearFecha($val, 'd/m/Y H:i') : '';
            $linea[] = $val;
        }
        fputcsv($out, $linea);
    }
    fclose($out);
    exit;
}

// ============================================================
// HTML - Vista previa imprimible
// ============================================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $titulo ?> — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 0.85rem; }
        .header-reporte { background: #1a2a4a; color: #fff; padding: 1rem 1.5rem; }
        @media print { .no-print { display: none !important; } }
        th { background: #f0f3f8; font-size: 0.75rem; }
    </style>
</head>
<body>
    <div class="header-reporte d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0"><?= APP_NAME ?></h4>
            <div><?= $titulo ?></div>
        </div>
        <div class="text-end small">
            <div>Generado: <?= $fecha ?></div>
            <div>Total: <?= count($rows) ?> registro(s)</div>
        </div>
    </div>

    <div class="p-3">
        <div class="no-print mb-3 d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir</button>
            <a href="<?= APP_URL ?>/modules/reportes/generar.php?tipo=<?= $tipo ?>&formato=csv" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i>Descargar CSV</a>
            <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Cerrar</button>
        </div>

        <?php if (empty($rows)): ?>
            <p class="text-muted">Sin registros para mostrar.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-sm table-striped">
                <thead>
                    <tr><?php foreach ($columnas as $col): ?><th><?= $col ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($campos as $campo): ?>
                    <td>
                        <?php
                        $val = $row[$campo] ?? '—';
                        if (in_array($campo, ['fecha_nacimiento', 'fecha_ingreso', 'fecha_baja', 'fecha_evento'])) {
                            $val = $val && $val !== '—' ? formatearFecha($val) : '—';
                        }
                        if ($campo === 'created_at') $val = $val && $val !== '—' ? formatearFecha($val, 'd/m/Y') : '—';
                        if ($campo === 'salario' && $val && $val !== '—') $val = formatearMonto($val);
                        echo limpiar($val ?: '—');
                        ?>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
