<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();

$id = intval($_GET['id'] ?? 0);
$db = getDB();
$persona = getPersona($id);

if (!$persona) {
    die("Persona no encontrada.");
}

// Historial completo
$historialAll = $db->prepare("SELECT hl.*, d.nombre as departamento, p.nombre as puesto FROM historial_laboral hl LEFT JOIN departamentos d ON hl.departamento_id = d.id LEFT JOIN puestos p ON hl.puesto_id = p.id WHERE hl.persona_id = ? ORDER BY hl.fecha_ingreso DESC");
$historialAll->execute([$id]);
$historialesAll = $historialAll->fetchAll();

// Documentos
$docStmt = $db->prepare("SELECT doc.*, cd.nombre as categoria FROM documentos doc LEFT JOIN categorias_documentos cd ON doc.categoria_id = cd.id WHERE doc.persona_id = ? ORDER BY doc.created_at DESC");
$docStmt->execute([$id]);
$documentos = $docStmt->fetchAll();

// Incidencias
$incStmt = $db->prepare("SELECT i.*, u.nombre as registrado_nombre FROM incidencias i LEFT JOIN usuarios u ON i.registrado_por = u.id WHERE i.persona_id = ? ORDER BY i.fecha_evento DESC");
$incStmt->execute([$id]);
$incidencias = $incStmt->fetchAll();

$nombreCompleto = nombreCompleto($persona);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Expediente - <?= limpiar($nombreCompleto) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: white; font-size: 12px; color: #333; }
        .expediente-container { max-width: 800px; margin: 20px auto; padding: 40px; border: 1px solid #eee; }
        .header-print { border-bottom: 2px solid #333; margin-bottom: 20px; padding-bottom: 10px; }
        .section-title { background-color: #f8f9fa; padding: 5px 10px; font-weight: bold; border-left: 4px solid #333; margin-top: 20px; margin-bottom: 10px; text-transform: uppercase; }
        .foto-perfil { width: 120px; height: 150px; object-fit: cover; border: 1px solid #ddd; padding: 2px; }
        .info-label { font-weight: bold; color: #555; width: 150px; display: inline-block; }
        @media print {
            .no-print { display: none; }
            .expediente-container { border: none; padding: 0; margin: 0; max-width: 100%; }
            body { margin: 0; padding: 0; }
        }
    </style>
</head>
<body>

<div class="no-print bg-dark text-white p-2 text-center">
    <button onclick="window.print()" class="btn btn-primary btn-sm me-2"><i class="bi bi-printer"></i> Imprimir / Guardar PDF</button>
    <button onclick="window.close()" class="btn btn-outline-light btn-sm">Cerrar</button>
</div>

<div class="expediente-container">
    <div class="header-print d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0"><?= APP_NAME ?></h4>
            <p class="text-muted mb-0">Expediente de Personal</p>
        </div>
        <div class="text-end">
            <p class="mb-0 small">Fecha de impresión: <?= date('d/m/Y H:i') ?></p>
            <p class="mb-0 small">Estatus: <strong><?= strtoupper($persona['estatus']) ?></strong></p>
        </div>
    </div>

    <div class="row">
        <div class="col-9">
            <div class="section-title">Datos Personales</div>
            <p><span class="info-label">Nombre:</span> <?= limpiar($nombreCompleto) ?></p>
            <p><span class="info-label">CURP:</span> <?= limpiar($persona['curp'] ?: '—') ?></p>
            <p><span class="info-label">RFC:</span> <?= limpiar($persona['rfc'] ?: '—') ?></p>
            <p><span class="info-label">Fecha Nacimiento:</span> <?= formatearFecha($persona['fecha_nacimiento']) ?> (<?= calcularEdad($persona['fecha_nacimiento']) ?> años)</p>
            <p><span class="info-label">Género:</span> <?= ucfirst($persona['genero'] ?: '—') ?></p>
            <p><span class="info-label">Estado Civil:</span> <?= ucfirst($persona['estado_civil'] ?: '—') ?></p>
            
            <div class="section-title">Contacto</div>
            <p><span class="info-label">Teléfono:</span> <?= limpiar($persona['telefono'] ?: '—') ?></p>
            <p><span class="info-label">Celular:</span> <?= limpiar($persona['celular'] ?: '—') ?></p>
            <p><span class="info-label">Correo:</span> <?= limpiar($persona['email'] ?: '—') ?></p>
            
            <div class="section-title">Dirección</div>
            <p><?= limpiar($persona['calle'] . ' ' . $persona['numero_ext'] . ($persona['numero_int'] ? ' Int. ' . $persona['numero_int'] : '')) ?></p>
            <p><?= limpiar($persona['colonia'] . ', ' . $persona['municipio'] . ', ' . $persona['estado'] . ' C.P. ' . $persona['codigo_postal']) ?></p>
        </div>
        <div class="col-3 text-center">
            <?php if ($persona['foto']): ?>
                <img src="<?= APP_URL ?>/<?= limpiar($persona['foto']) ?>" class="foto-perfil mt-4" alt="Foto">
            <?php else: ?>
                <div class="foto-perfil mt-4 d-flex align-items-center justify-content-center bg-light text-muted">Sin Foto</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="section-title">Información Laboral Actual</div>
    <div class="row">
        <div class="col-6">
            <p><span class="info-label">Departamento:</span> <?= limpiar($persona['departamento_nombre'] ?: '—') ?></p>
            <p><span class="info-label">Puesto:</span> <?= limpiar($persona['puesto_nombre'] ?: '—') ?></p>
        </div>
        <div class="col-6">
            <p><span class="info-label">Fecha Ingreso:</span> <?= formatearFecha($persona['fecha_ingreso']) ?></p>
            <p><span class="info-label">Salario:</span> <?= formatearMonto($persona['salario']) ?></p>
        </div>
    </div>

    <?php if (count($historialesAll) > 1): ?>
    <div class="section-title">Historial Laboral Completo</div>
    <table class="table table-sm table-bordered">
        <thead class="table-light">
            <tr>
                <th>Departamento</th>
                <th>Puesto</th>
                <th>Fecha Ingreso</th>
                <th>Fecha Baja</th>
                <th>Motivo</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($historialesAll as $h): ?>
            <tr>
                <td><?= limpiar($h['departamento'] ?: '—') ?></td>
                <td><?= limpiar($h['puesto'] ?: '—') ?></td>
                <td><?= formatearFecha($h['fecha_ingreso']) ?></td>
                <td><?= formatearFecha($h['fecha_baja']) ?></td>
                <td class="small"><?= limpiar($h['motivo_baja'] ?: '—') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($documentos)): ?>
    <div class="section-title">Documentos en Expediente</div>
    <table class="table table-sm table-bordered">
        <thead class="table-light">
            <tr>
                <th>Categoría</th>
                <th>Nombre del Archivo</th>
                <th>Fecha de Carga</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($documentos as $doc): ?>
            <tr>
                <td><?= limpiar($doc['categoria'] ?: 'General') ?></td>
                <td><?= limpiar($doc['nombre_original']) ?></td>
                <td><?= formatearFecha($doc['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($incidencias)): ?>
    <div class="section-title">Historial de Incidencias</div>
    <table class="table table-sm table-bordered">
        <thead class="table-light">
            <tr>
                <th>Fecha</th>
                <th>Descripción</th>
                <th>Registrado por</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($incidencias as $inc): ?>
            <tr>
                <td style="width: 100px;"><?= formatearFecha($inc['fecha_evento']) ?></td>
                <td><?= nl2br(limpiar($inc['descripcion'])) ?></td>
                <td style="width: 150px;"><?= limpiar($inc['registrado_nombre']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="mt-5 pt-5 text-center">
        <div style="border-top: 1px solid #333; width: 250px; margin: 0 auto;"></div>
        <p class="mt-2 mb-0">Firma del Responsable</p>
        <p class="small text-muted"><?= limpiar($usuario['nombre'] ?? 'Administrador') ?></p>
    </div>
</div>

<script>
    window.onload = function() {
        // Opcional: imprimir automáticamente al cargar
        // window.print();
    }
</script>
</body>
</html>