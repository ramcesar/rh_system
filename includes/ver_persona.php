<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

verificarSesion();

$id = intval($_GET['id'] ?? 0);
$modo = $modo ?? 'aspirante';

$db = getDB();
$persona = getPersona($id);
if (!$persona) {
    setFlash('error', 'Persona no encontrada.');
    redirect(APP_URL . '/index.php');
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

// Evaluaciones
$evaStmt = $db->prepare("SELECT e.*, u.nombre as registrado_nombre FROM evaluaciones e LEFT JOIN usuarios u ON e.registrado_por = u.id WHERE e.persona_id = ? ORDER BY e.fecha_evaluacion DESC");
$evaStmt->execute([$id]);
$evaluaciones = $evaStmt->fetchAll();

$pageTitle = 'Expediente: ' . nombreCompleto($persona);
include __DIR__ . '/header.php';

$modulo = $persona['estatus'];
if ($modulo === 'activo') $modulo = 'empleado';
elseif ($modulo === 'baja') $modulo = 'baja';
?>

<!-- ENCABEZADO DEL EXPEDIENTE -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= APP_URL ?>/modules/<?= $modulo ?>s/index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Regresar
    </a>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/modules/reportes/expediente_pdf.php?id=<?= $id ?>" target="_blank" class="btn btn-sm btn-primary">
            <i class="bi bi-file-pdf me-1"></i>Imprimir Expediente
        </a>
        <a href="<?= APP_URL ?>/modules/<?= $modulo ?>s/form.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-pencil me-1"></i>Editar
        </a>
        <?php if ($persona['estatus'] === 'aspirante'): ?>
        <a href="<?= APP_URL ?>/modules/aspirantes/contratar.php?id=<?= $id ?>" class="btn btn-sm btn-success">
            <i class="bi bi-person-check me-1"></i>Contratar
        </a>
        <?php endif; ?>
        <?php if ($persona['estatus'] === 'activo'): ?>
        <a href="<?= APP_URL ?>/modules/empleados/baja.php?id=<?= $id ?>" class="btn btn-sm btn-danger">
            <i class="bi bi-person-x me-1"></i>Dar de Baja
        </a>
        <?php endif; ?>
        <?php if ($persona['estatus'] === 'baja'): ?>
        <a href="<?= APP_URL ?>/modules/bajas/reactivar.php?id=<?= $id ?>" class="btn btn-sm btn-success">
            <i class="bi bi-person-check me-1"></i>Reactivar
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <!-- PERFIL -->
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-body text-center py-4">
                <?php if ($persona['foto']): ?>
                    <img src="<?= APP_URL ?>/<?= limpiar($persona['foto']) ?>" class="foto-perfil-lg mb-3" alt="Foto">
                <?php else: ?>
                    <div class="foto-placeholder-lg mb-3"><?= strtoupper(substr($persona['nombre'],0,1) . substr($persona['apellido_paterno'],0,1)) ?></div>
                <?php endif; ?>
                <h5 class="fw-bold mb-1"><?= limpiar(nombreCompleto($persona)) ?></h5>
                <div class="mb-2"><?= badgeEstatus($persona['estatus']) ?></div>
                <?php if ($persona['puesto_nombre']): ?>
                <div class="text-muted small"><i class="bi bi-briefcase me-1"></i><?= limpiar($persona['puesto_nombre']) ?></div>
                <?php endif; ?>
                <?php if ($persona['departamento_nombre']): ?>
                <div class="text-muted small"><i class="bi bi-building me-1"></i><?= limpiar($persona['departamento_nombre']) ?></div>
                <?php endif; ?>
                <?php if ($persona['fecha_ingreso']): ?>
                <div class="text-muted small mt-1"><i class="bi bi-calendar me-1"></i>Ingreso: <?= formatearFecha($persona['fecha_ingreso']) ?></div>
                <?php endif; ?>
                <?php if ($persona['salario']): ?>
                <div class="text-muted small"><i class="bi bi-currency-dollar me-1"></i><?= formatearMonto($persona['salario']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- CONTACTO RÁPIDO -->
        <div class="card">
            <div class="card-header"><i class="bi bi-telephone me-2"></i>Contacto</div>
            <div class="card-body small">
                <?php if ($persona['telefono']): ?><div class="mb-1"><i class="bi bi-telephone text-muted me-2"></i><?= limpiar($persona['telefono']) ?></div><?php endif; ?>
                <?php if ($persona['celular']): ?><div class="mb-1"><i class="bi bi-phone text-muted me-2"></i><?= limpiar($persona['celular']) ?></div><?php endif; ?>
                <?php if ($persona['email']): ?><div class="mb-1"><i class="bi bi-envelope text-muted me-2"></i><?= limpiar($persona['email']) ?></div><?php endif; ?>
                <?php if (!$persona['telefono'] && !$persona['celular'] && !$persona['email']): ?><span class="text-muted">Sin datos de contacto.</span><?php endif; ?>
                <?php if ($persona['contacto_emergencia_nombre']): ?>
                <hr class="my-2">
                <div class="fw-semibold text-muted" style="font-size:0.7rem">EMERGENCIA</div>
                <div><?= limpiar($persona['contacto_emergencia_nombre']) ?></div>
                <div class="text-muted"><?= limpiar($persona['contacto_emergencia_parentesco']) ?> — <?= limpiar($persona['contacto_emergencia_telefono']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- DETALLE -->
    <div class="col-md-9">
        <!-- TABS -->
        <ul class="nav nav-tabs mb-3" id="expTabs">
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#datos">Datos Personales</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#historial">Historial Laboral <span class="badge bg-secondary"><?= count($historialesAll) ?></span></a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#docs">Documentos <span class="badge bg-secondary"><?= count($documentos) ?></span></a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#incidencias">Incidencias <span class="badge bg-secondary"><?= count($incidencias) ?></span></a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#evaluaciones">Evaluaciones <span class="badge bg-secondary"><?= count($evaluaciones) ?></span></a></li>
        </ul>

        <div class="tab-content">
            <!-- TAB: DATOS PERSONALES -->
            <div class="tab-pane fade show active" id="datos">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <?php
                            $campos = [
                                'CURP' => $persona['curp'],
                                'RFC' => $persona['rfc'],
                                'Fecha de Nacimiento' => formatearFecha($persona['fecha_nacimiento']),
                                'Género' => ucfirst($persona['genero'] ?? ''),
                                'Estado Civil' => ucwords(str_replace('_', ' ', $persona['estado_civil'] ?? '')),
                                'Tipo de Contrato' => ucfirst($persona['tipo_contrato'] ?? ''),
                            ];
                            foreach ($campos as $label => $valor):
                                if (empty($valor)) continue;
                            ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-semibold"><?= $label ?></div>
                                <div><?= limpiar($valor) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <?php
                        $dir = trim(implode(' ', array_filter([
                            $persona['calle'], $persona['numero_ext'] ? '#' . $persona['numero_ext'] : '',
                            $persona['numero_int'] ? 'Int. ' . $persona['numero_int'] : '',
                            $persona['colonia'],
                            $persona['municipio'],
                            $persona['estado'],
                            $persona['codigo_postal'] ? 'C.P. ' . $persona['codigo_postal'] : '',
                        ])));
                        ?>
                        <?php if ($dir): ?>
                        <hr>
                        <div class="text-muted small fw-semibold">Domicilio</div>
                        <div><i class="bi bi-geo-alt me-1"></i><?= limpiar($dir) ?></div>
                        <?php endif; ?>

                        <?php if ($persona['notas']): ?>
                        <hr>
                        <div class="text-muted small fw-semibold">Notas</div>
                        <div class="text-muted"><?= nl2br(limpiar($persona['notas'])) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB: HISTORIAL LABORAL -->
            <div class="tab-pane fade" id="historial">
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($historialesAll)): ?>
                            <div class="empty-state"><i class="bi bi-briefcase"></i>Sin historial laboral.</div>
                        <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($historialesAll as $hl): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot <?= $hl['fecha_baja'] ? 'baja' : '' ?>"></div>
                                <div class="card border-0 bg-light">
                                    <div class="card-body py-2 px-3">
                                        <div class="d-flex justify-content-between">
                                            <strong><?= limpiar($hl['puesto'] ?? 'Sin puesto') ?></strong>
                                            <span class="small text-muted"><?= formatearFecha($hl['fecha_ingreso']) ?> — <?= $hl['fecha_baja'] ? formatearFecha($hl['fecha_baja']) : '<span class="text-success">Actual</span>' ?></span>
                                        </div>
                                        <div class="text-muted small"><?= limpiar($hl['departamento'] ?? '—') ?> · <?= ucfirst($hl['tipo_contrato'] ?? '—') ?> · <?= $hl['salario'] ? formatearMonto($hl['salario']) : '—' ?></div>
                                        <?php if ($hl['motivo_baja']): ?>
                                        <div class="text-danger small mt-1"><i class="bi bi-x-circle me-1"></i><?= limpiar($hl['motivo_baja']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB: DOCUMENTOS -->
            <div class="tab-pane fade" id="docs">
                <div class="d-flex justify-content-end mb-2">
                    <a href="<?= APP_URL ?>/modules/documentos/subir.php?persona_id=<?= $id ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-upload me-1"></i>Subir Documento
                    </a>
                </div>
                <?php if (empty($documentos)): ?>
                    <div class="card"><div class="empty-state"><i class="bi bi-folder2"></i>Sin documentos subidos.</div></div>
                <?php else: ?>
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Categoría</th><th>Archivo</th><th>Tamaño</th><th>Fecha</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($documentos as $doc): ?>
                                <tr>
                                    <td><span class="badge bg-primary"><?= limpiar($doc['categoria'] ?? 'Otro') ?></span></td>
                                    <td class="small">
                                        <i class="bi bi-<?= $doc['tipo_mime'] === 'application/pdf' ? 'file-pdf text-danger' : 'file-image text-primary' ?> me-1"></i>
                                        <?= limpiar($doc['nombre_original']) ?>
                                        <?php if ($doc['descripcion']): ?><div class="text-muted" style="font-size:0.75rem"><?= limpiar($doc['descripcion']) ?></div><?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= formatearTamanio($doc['tamanio']) ?></td>
                                    <td class="small text-muted"><?= formatearFecha($doc['created_at'], 'd/m/Y') ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= APP_URL ?>/<?= limpiar($doc['ruta']) ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Ver"><i class="bi bi-eye"></i></a>
                                            <a href="<?= APP_URL ?>/modules/documentos/eliminar.php?id=<?= $doc['id'] ?>&persona_id=<?= $id ?>" class="btn btn-outline-danger btn-sm" data-confirm="¿Eliminar este documento?"><i class="bi bi-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- TAB: INCIDENCIAS -->
            <div class="tab-pane fade" id="incidencias">
                <div class="d-flex justify-content-end mb-2">
                    <a href="<?= APP_URL ?>/modules/incidencias/form.php?persona_id=<?= $id ?>" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-plus-circle me-1"></i>Registrar Incidencia
                    </a>
                </div>
                <?php if (empty($incidencias)): ?>
                    <div class="card"><div class="empty-state"><i class="bi bi-journal-check"></i>Sin incidencias registradas.</div></div>
                <?php else: ?>
                <?php foreach ($incidencias as $inc): ?>
                <div class="card mb-2">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold"><i class="bi bi-calendar-event me-1 text-muted"></i><?= formatearFecha($inc['fecha_evento']) ?></span>
                            <div class="btn-group btn-group-sm">
                                <a href="<?= APP_URL ?>/modules/incidencias/form.php?id=<?= $inc['id'] ?>&persona_id=<?= $id ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                                <a href="<?= APP_URL ?>/modules/incidencias/eliminar.php?id=<?= $inc['id'] ?>&persona_id=<?= $id ?>" class="btn btn-outline-danger btn-sm" data-confirm="¿Eliminar esta incidencia?"><i class="bi bi-trash"></i></a>
                            </div>
                        </div>
                        <p class="mb-1 mt-2"><?= nl2br(limpiar($inc['descripcion'])) ?></p>
                        <div class="text-muted" style="font-size:0.75rem"><i class="bi bi-person me-1"></i>Registrado por: <?= limpiar($inc['registrado_nombre'] ?? 'Sistema') ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- TAB: EVALUACIONES -->
            <div class="tab-pane fade" id="evaluaciones">
                <div class="d-flex justify-content-end mb-2">
                    <a href="<?= APP_URL ?>/modules/evaluaciones/form.php?persona_id=<?= $id ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Registrar Evaluación
                    </a>
                </div>
                <?php if (empty($evaluaciones)): ?>
                    <div class="card"><div class="empty-state"><i class="bi bi-clipboard-check"></i>Sin evaluaciones registradas.</div></div>
                <?php else: ?>
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Tipo</th><th>Examen</th><th>Fecha</th><th>Resultado</th><th>Puntaje</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($evaluaciones as $eva): ?>
                                <tr>
                                    <td><span class="badge bg-info text-dark"><?= ucfirst($eva['tipo']) ?></span></td>
                                    <td class="small fw-semibold"><?= limpiar($eva['nombre_examen']) ?></td>
                                    <td class="small text-muted"><?= formatearFecha($eva['fecha_evaluacion']) ?></td>
                                    <td class="small"><?= nl2br(limpiar($eva['resultado_descripcion'])) ?></td>
                                    <td class="small fw-bold"><?= $eva['resultado_puntaje'] ? $eva['resultado_puntaje'] . '%' : '—' ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= APP_URL ?>/modules/evaluaciones/form.php?id=<?= $eva['id'] ?>&persona_id=<?= $id ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                                            <a href="<?= APP_URL ?>/modules/evaluaciones/eliminar.php?id=<?= $eva['id'] ?>&persona_id=<?= $id ?>" class="btn btn-outline-danger btn-sm" data-confirm="¿Eliminar esta evaluación?"><i class="bi bi-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
