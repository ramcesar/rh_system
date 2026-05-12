<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

verificarSesion();

// Este formulario sirve para aspirantes y empleados
// $modo = 'aspirante' | 'empleado'
// Incluir desde el directorio correcto
$modo = $modo ?? 'aspirante'; // definido antes de incluir
$db = getDB();

$id = intval($_GET['id'] ?? 0);
$esEdicion = $id > 0;
$persona = [];
$historial = [];

if ($esEdicion) {
    $persona = getPersona($id);
    
    // Si no encontramos a la persona por ID, redirigimos
    if (!$persona) {
        setFlash('error', 'El registro ID: ' . $id . ' no existe en la base de datos.');
        redirect(APP_URL . '/modules/' . $modo . 's/index.php');
    }
    
    // Mapeo de modo a estatus real de base de datos
    // Si modo es 'empleado', buscamos estatus 'activo'
    // Si modo es 'aspirante', buscamos estatus 'aspirante'
    $estatusEsperado = ($modo === 'empleado') ? 'activo' : $modo;

    // Si el estatus no coincide, permitimos si es una transición lógica (ej: contratar aspirante)
    // Pero si es una discrepancia total, informamos
    if ($persona['estatus'] !== $estatusEsperado) {
        if (!($persona['estatus'] === 'aspirante' && $modo === 'empleado')) {
            // No redirigimos por ahora, solo cambiamos el modo para que el formulario cargue
            // o simplemente dejamos que continúe si queremos ser flexibles.
            // Para debug, vamos a dejar que continúe pero con una advertencia
            // setFlash('warning', 'Editando registro con estatus: ' . $persona['estatus']);
        }
    }
    
    // Historial laboral activo
    $stmt = $db->prepare("SELECT * FROM historial_laboral WHERE persona_id = ? AND activo = 1");
    $stmt->execute([$id]);
    $historial = $stmt->fetch() ?: [];
}

$departamentos = getDepartamentos();
$puestos = getPuestos();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    // --- Validar campos obligatorios ---
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    if (empty($nombre)) $errors[] = 'El nombre es obligatorio.';
    if (empty($apellido_paterno)) $errors[] = 'El apellido paterno es obligatorio.';

    // La fecha de ingreso es obligatoria para todos
    if (empty($_POST['fecha_ingreso'])) {
        $errors[] = 'La fecha de ingreso es obligatoria.';
    }

    // Validar duplicados de CURP y RFC
    $curp = strtoupper(trim($_POST['curp'] ?? ''));
    $rfc = strtoupper(trim($_POST['rfc'] ?? ''));
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';

    // Validaciones de formato y lógica
    if (!empty($curp)) {
        if (!validarCURP($curp)) {
            $errors[] = "El formato de la CURP '$curp' no es válido.";
        } else {
            $stmt_check = $db->prepare("SELECT id FROM personas WHERE curp = ? AND id != ?");
            $stmt_check->execute([$curp, $id]);
            if ($stmt_check->fetch()) {
                $errors[] = "La CURP '$curp' ya está registrada para otra persona.";
            }
        }
    }

    if (!empty($rfc)) {
        if (!validarRFC($rfc)) {
            $errors[] = "El formato del RFC '$rfc' no es válido.";
        } else {
            $stmt_check = $db->prepare("SELECT id FROM personas WHERE rfc = ? AND id != ?");
            $stmt_check->execute([$rfc, $id]);
            if ($stmt_check->fetch()) {
                $errors[] = "El RFC '$rfc' ya está registrado para otra persona.";
            }
        }
    }

    if (!empty($fecha_nacimiento)) {
        if (!esMayorDeEdad($fecha_nacimiento)) {
            $errors[] = "La persona debe ser mayor de edad (actualmente tiene " . calcularEdad($fecha_nacimiento) . " años).";
        }
    }

    if (empty($errors)) {
        // Datos personales
        $data = [
            'estatus'                      => ($modo === 'empleado' ? 'activo' : $modo),
            'nombre'                       => $nombre,
            'apellido_paterno'             => $apellido_paterno,
            'apellido_materno'             => trim($_POST['apellido_materno'] ?? ''),
            'curp'                         => strtoupper(trim($_POST['curp'] ?? '')) ?: null,
            'rfc'                          => strtoupper(trim($_POST['rfc'] ?? '')) ?: null,
            'fecha_nacimiento'             => $_POST['fecha_nacimiento'] ?: null,
            'genero'                       => $_POST['genero'] ?: null,
            'estado_civil'                 => $_POST['estado_civil'] ?: null,
            'telefono'                     => trim($_POST['telefono'] ?? ''),
            'celular'                      => trim($_POST['celular'] ?? ''),
            'email'                        => trim($_POST['email'] ?? ''),
            'calle'                        => trim($_POST['calle'] ?? ''),
            'numero_ext'                   => trim($_POST['numero_ext'] ?? ''),
            'numero_int'                   => trim($_POST['numero_int'] ?? ''),
            'colonia'                      => trim($_POST['colonia'] ?? ''),
            'municipio'                    => trim($_POST['municipio'] ?? ''),
            'estado'                       => trim($_POST['estado'] ?? ''),
            'codigo_postal'                => trim($_POST['codigo_postal'] ?? ''),
            'contacto_emergencia_nombre'   => trim($_POST['contacto_emergencia_nombre'] ?? ''),
            'contacto_emergencia_telefono' => trim($_POST['contacto_emergencia_telefono'] ?? ''),
            'contacto_emergencia_parentesco' => trim($_POST['contacto_emergencia_parentesco'] ?? ''),
            'notas'                        => trim($_POST['notas'] ?? ''),
        ];

        // Foto
        if (!empty($_FILES['foto']['name'])) {
            $fotoResult = subirFoto($_FILES['foto'], $esEdicion ? $id : 'tmp');
            if (isset($fotoResult['error'])) {
                $errors[] = $fotoResult['error'];
            } else {
                $data['foto'] = $fotoResult['ruta'];
            }
        }

        if (empty($errors)) {
            if ($esEdicion) {
                $keys = array_keys($data);
                $placeholders = [];
                foreach ($keys as $k) {
                    $placeholders[] = "$k = ?";
                }
                $sets = implode(', ', $placeholders);
                $stmt = $db->prepare("UPDATE personas SET $sets WHERE id = ?");
                $stmt->execute(array_merge(array_values($data), [$id]));

                // Actualizar historial laboral si aplica
                if ($modo === 'empleado' || !empty($_POST['fecha_ingreso'])) {
                    $hl = [
                        'departamento_id' => $_POST['departamento_id'] ?: null,
                        'puesto_id'       => $_POST['puesto_id'] ?: null,
                        'tipo_contrato'   => $_POST['tipo_contrato'] ?: null,
                        'salario'         => $_POST['salario'] ?: null,
                        'fecha_ingreso'   => $_POST['fecha_ingreso'] ?: null,
                    ];
                    if (!empty($historial['id'])) {
                        $stmt2 = $db->prepare("UPDATE historial_laboral SET departamento_id=?, puesto_id=?, tipo_contrato=?, salario=?, fecha_ingreso=? WHERE id=?");
                        $params = array_values($hl);
                        $params[] = $historial['id'];
                        $stmt2->execute($params);
                    } else {
                        $stmt2 = $db->prepare("INSERT INTO historial_laboral (persona_id, departamento_id, puesto_id, tipo_contrato, salario, fecha_ingreso, activo) VALUES (?,?,?,?,?,?,1)");
                        $params = array_merge([$id], array_values($hl));
                        $stmt2->execute($params);
                    }
                }

                registrarLog('editar_persona', "Editó {$modo} ID: $id");
                setFlash('success', ucfirst($modo) . ' actualizado correctamente.');
                redirect(APP_URL . "/modules/{$modo}s/ver.php?id=$id");
            } else {
                // Insertar nueva persona
                $cols = implode(', ', array_keys($data));
                $placeholders = implode(', ', array_fill(0, count($data), '?'));
                $stmt = $db->prepare("INSERT INTO personas ($cols) VALUES ($placeholders)");
                $stmt->execute(array_values($data));
                $newId = $db->lastInsertId();

                // Renombrar foto si era tmp
                if (isset($fotoResult) && str_contains($data['foto'] ?? '', '/tmp/')) {
                    $newFoto = subirFoto(['name' => 'na', 'error' => 99, 'size' => 0, 'tmp_name' => ''], $newId);
                }

                // Historial laboral
                if ($modo === 'empleado' || !empty($_POST['fecha_ingreso'])) {
                    $stmt2 = $db->prepare("INSERT INTO historial_laboral (persona_id, departamento_id, puesto_id, tipo_contrato, salario, fecha_ingreso, activo) VALUES (?,?,?,?,?,?,1)");
                    $stmt2->execute([
                        $newId,
                        $_POST['departamento_id'] ?: null,
                        $_POST['puesto_id'] ?: null,
                        $_POST['tipo_contrato'] ?: null,
                        $_POST['salario'] ?: null,
                        $_POST['fecha_ingreso'] ?: null,
                    ]);
                }

                registrarLog('crear_persona', "Creó {$modo} ID: $newId");
                setFlash('success', ucfirst($modo) . ' registrado correctamente.');
                redirect(APP_URL . "/modules/{$modo}s/ver.php?id=$newId");
            }
        }
    }
    // Si hay errores, poblar $persona con POST para re-mostrar
    if (!empty($errors)) {
        $persona = array_merge($persona, $_POST);
        $historial = array_merge($historial, $_POST);
    }
}

$pageTitle = ($esEdicion ? 'Editar' : 'Nuevo') . ' ' . ucfirst($modo);
include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= APP_URL ?>/modules/<?= $modo ?>s/<?= $esEdicion ? 'ver.php?id='.$id : 'index.php' ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Regresar
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <strong>Por favor corrige los siguientes errores:</strong>
    <ul class="mb-0 mt-1"><?php foreach ($errors as $e): ?><li><?= limpiar($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<?php inputCSRF(); ?>
<div class="row g-3">

    <!-- COLUMNA IZQUIERDA - FOTO -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <?php if (!empty($persona['foto'])): ?>
                    <img id="fotoPreview" src="<?= APP_URL ?>/<?= limpiar($persona['foto']) ?>" class="foto-perfil-lg mb-3" alt="Foto">
                <?php else: ?>
                    <div class="foto-placeholder-lg mb-3" id="fotoPlaceholder">
                        <?= strtoupper(substr($persona['nombre'] ?? 'N', 0, 1) . substr($persona['apellido_paterno'] ?? 'A', 0, 1)) ?>
                    </div>
                    <img id="fotoPreview" src="" class="foto-perfil-lg mb-3" style="display:none" alt="Foto">
                <?php endif; ?>
                <label class="btn btn-sm btn-outline-primary w-100 mb-1">
                    <i class="bi bi-camera me-1"></i>Cambiar foto
                    <input type="file" name="foto" id="foto" accept=".jpg,.jpeg,.png" class="d-none">
                </label>
                <div class="text-muted" style="font-size:0.7rem">JPG o PNG, máx 2MB</div>
            </div>
        </div>
    </div>

    <!-- COLUMNA DERECHA - DATOS -->
    <div class="col-md-9">
        <!-- DATOS PERSONALES -->
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-person me-2"></i>Datos Personales
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Nombre(s) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nombre" value="<?= limpiar($persona['nombre'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Apellido Paterno <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="apellido_paterno" value="<?= limpiar($persona['apellido_paterno'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Apellido Materno</label>
                        <input type="text" class="form-control" name="apellido_materno" value="<?= limpiar($persona['apellido_materno'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">CURP</label>
                        <input type="text" class="form-control text-uppercase" name="curp" id="curp" value="<?= limpiar($persona['curp'] ?? '') ?>" maxlength="18">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">RFC</label>
                        <input type="text" class="form-control text-uppercase" name="rfc" id="rfc" value="<?= limpiar($persona['rfc'] ?? '') ?>" maxlength="13">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha de Nacimiento</label>
                        <input type="date" class="form-control" name="fecha_nacimiento" id="fecha_nacimiento" value="<?= limpiar($persona['fecha_nacimiento'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Género</label>
                        <select class="form-select" name="genero">
                            <option value="">— Selecciona —</option>
                            <option value="masculino" <?= ($persona['genero'] ?? '') === 'masculino' ? 'selected' : '' ?>>Masculino</option>
                            <option value="femenino" <?= ($persona['genero'] ?? '') === 'femenino' ? 'selected' : '' ?>>Femenino</option>
                            <option value="otro" <?= ($persona['genero'] ?? '') === 'otro' ? 'selected' : '' ?>>Otro</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Estado Civil</label>
                        <select class="form-select" name="estado_civil">
                            <option value="">— Selecciona —</option>
                            <?php foreach (['soltero'=>'Soltero','casado'=>'Casado','divorciado'=>'Divorciado','viudo'=>'Viudo','union_libre'=>'Unión Libre'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= ($persona['estado_civil'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONTACTO -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-telephone me-2"></i>Contacto</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" name="telefono" value="<?= limpiar($persona['telefono'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Celular</label>
                        <input type="tel" class="form-control" name="celular" value="<?= limpiar($persona['celular'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" name="email" value="<?= limpiar($persona['email'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- DIRECCIÓN -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Dirección</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Calle</label>
                        <input type="text" class="form-control" name="calle" value="<?= limpiar($persona['calle'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Núm. Ext.</label>
                        <input type="text" class="form-control" name="numero_ext" value="<?= limpiar($persona['numero_ext'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Núm. Int.</label>
                        <input type="text" class="form-control" name="numero_int" value="<?= limpiar($persona['numero_int'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Colonia</label>
                        <input type="text" class="form-control" name="colonia" id="colonia" value="<?= limpiar($persona['colonia'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Municipio</label>
                        <input type="text" class="form-control" name="municipio" id="municipio" value="<?= limpiar($persona['municipio'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Estado</label>
                        <input type="text" class="form-control" name="estado" id="estado" value="<?= limpiar($persona['estado'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">C.P.</label>
                        <input type="text" class="form-control" name="codigo_postal" id="codigo_postal" value="<?= limpiar($persona['codigo_postal'] ?? '') ?>" maxlength="5">
                    </div>
                </div>
            </div>
        </div>

        <!-- CONTACTO DE EMERGENCIA -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-heart-pulse me-2"></i>Contacto de Emergencia</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" name="contacto_emergencia_nombre" value="<?= limpiar($persona['contacto_emergencia_nombre'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" class="form-control" name="contacto_emergencia_telefono" value="<?= limpiar($persona['contacto_emergencia_telefono'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Parentesco</label>
                        <input type="text" class="form-control" name="contacto_emergencia_parentesco" value="<?= limpiar($persona['contacto_emergencia_parentesco'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- DATOS LABORALES -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-briefcase me-2"></i>Datos Laborales <?= $modo === 'aspirante' ? '<span class="badge bg-secondary ms-2" style="font-size:0.7rem">Opcional para aspirante</span>' : '' ?></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Departamento</label>
                        <select class="form-select" name="departamento_id" id="departamento_id">
                            <option value="">— Selecciona —</option>
                            <?php foreach ($departamentos as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= ($historial['departamento_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= limpiar($d['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Puesto</label>
                        <select class="form-select" name="puesto_id" id="puesto_id" data-current="<?= $historial['puesto_id'] ?? '' ?>">
                            <option value="">— Selecciona departamento primero —</option>
                            <?php foreach ($puestos as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($historial['puesto_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= limpiar($p['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tipo de Contrato</label>
                        <select class="form-select" name="tipo_contrato">
                            <option value="">— Selecciona —</option>
                            <?php foreach (['indefinido'=>'Indefinido','temporal'=>'Temporal','honorarios'=>'Honorarios','practicas'=>'Prácticas','otro'=>'Otro'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= ($historial['tipo_contrato'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Salario</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" name="salario" step="0.01" value="<?= limpiar($historial['salario'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha de Ingreso <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="fecha_ingreso" value="<?= limpiar($historial['fecha_ingreso'] ?? '') ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- NOTAS -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-sticky me-2"></i>Notas adicionales</div>
            <div class="card-body">
                <textarea class="form-control" name="notas" rows="3" placeholder="Observaciones generales..."><?= limpiar($persona['notas'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- BOTONES -->
        <div class="d-flex gap-2 justify-content-end">
            <a href="<?= APP_URL ?>/modules/<?= $modo ?>s/index.php" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i><?= $esEdicion ? 'Guardar cambios' : 'Registrar ' . ucfirst($modo) ?>
            </button>
        </div>
    </div>
</div>
</form>

<?php include __DIR__ . '/footer.php'; ?>
