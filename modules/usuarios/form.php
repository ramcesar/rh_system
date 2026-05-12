<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$db = getDB();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$esEdicion = ($id > 0);
$usuario = null;

if ($esEdicion) {
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();
    
    if (!$usuario) {
        setFlash('error', 'Usuario no encontrado.');
        redirect(APP_URL . '/modules/usuarios/index.php');
    }
}

$pageTitle = ($esEdicion ? 'Editar' : 'Nuevo') . ' Usuario';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');

    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $activo = isset($_POST['activo']) ? 1 : 0;
    $autorizado = isset($_POST['autorizado']) ? 1 : 0;

    $errors = [];
    if (empty($nombre)) $errors[] = 'El nombre es obligatorio.';
    if (empty($email)) $errors[] = 'El email es obligatorio.';
    if ($esEdicion && !empty($password) && strlen($password) < 6) $errors[] = 'La nueva contraseña debe tener al menos 6 caracteres.';

    // Validar email único
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) {
        $errors[] = "El correo '$email' ya está registrado para otro usuario.";
    }

    if (empty($errors)) {
        if ($esEdicion) {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("UPDATE usuarios SET nombre = ?, email = ?, password = ?, activo = ?, autorizado = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $hash, $activo, $autorizado, $id]);
            } else {
                $stmt = $db->prepare("UPDATE usuarios SET nombre = ?, email = ?, activo = ?, autorizado = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $activo, $autorizado, $id]);
            }
            registrarLog('editar_usuario', "Editó al usuario: $email");
            setFlash('success', 'Usuario actualizado correctamente.');
        } else {
            // Nuevo usuario: Generar token de activación/password
            $token = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Password inicial aleatorio (no se usará, el usuario pondrá el suyo)
            $hash_tmp = password_hash(bin2hex(random_bytes(10)), PASSWORD_BCRYPT);
            
            $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password, activo, autorizado, token_recuperacion, token_expira) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $email, $hash_tmp, 1, 1, $token, $expira]);
            
            $link = APP_URL . "/auth/restablecer.php?token=" . $token;
            $asunto = "Bienvenido al Sistema RH - Crea tu contraseña";
            $logo_url = APP_URL . "/assets/img/gnsys-expansion.png";
            $cuerpo = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                    <div style='text-align: center; background-color: #1a2a4a; padding: 20px; border-radius: 10px 10px 0 0;'>
                        <img src='$logo_url' alt='Logo' style='max-width: 200px; height: auto;'>
                    </div>
                    <div style='padding: 30px; background-color: #ffffff;'>
                        <h2 style='color: #333; margin-top: 0;'>¡Bienvenido al Sistema RH, $nombre!</h2>
                        <p style='color: #666; line-height: 1.6;'>Se ha creado una cuenta para ti. Para comenzar a utilizar el sistema, por favor crea tu contraseña haciendo clic en el siguiente enlace:</p>
                        <div style='text-align: center; margin: 35px 0;'>
                            <a href='$link' style='background-color: #0d6efd; color: white; padding: 14px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>Establecer mi contraseña</a>
                        </div>
                        <p style='color: #999; font-size: 13px;'>Este enlace expirará en 24 horas.</p>
                        <p style='color: #999; font-size: 13px;'>Si no puedes hacer clic en el botón, copia y pega este enlace en tu navegador:<br>$link</p>
                    </div>
                </div>
            ";
            
            if (enviarCorreo($email, $asunto, $cuerpo)) {
                registrarLog('crear_usuario', "Creó al usuario: $email y envió correo de bienvenida");
                setFlash('success', 'Usuario creado. Se ha enviado un correo para que establezca su contraseña.');
            } else {
                registrarLog('crear_usuario_error_correo', "Creó al usuario: $email pero falló el envío del correo");
                setFlash('warning', 'Usuario creado, pero no se pudo enviar el correo de bienvenida. El usuario deberá usar la opción de recuperar contraseña.');
            }
        }
        redirect(APP_URL . '/modules/usuarios/index.php');
    }
    
    // Si hay errores, repoblar el objeto usuario para no perder los datos y evitar warnings
    $usuario = [
        'nombre' => $nombre,
        'email' => $email,
        'activo' => $activo,
        'autorizado' => $autorizado
    ];
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-person-gear me-2"></i><?= $pageTitle ?></h4>
    <a href="<?= APP_URL ?>/modules/usuarios/index.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Regresar
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= $error ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <form method="POST">
            <?php inputCSRF(); ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre Completo</label>
                    <input type="text" name="nombre" class="form-control" value="<?= $usuario ? limpiar($usuario['nombre']) : '' ?>" placeholder="Ej. Juan Pérez López" required autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control" value="<?= $usuario ? limpiar($usuario['email']) : '' ?>" placeholder="usuario@empresa.com" required autocomplete="off">
                </div>
                <?php if ($esEdicion): ?>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Cambiar Contraseña (dejar vacío para mantener)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <?php else: ?>
                <div class="col-md-6 d-flex align-items-center">
                    <div class="alert alert-info py-2 mb-0 w-100">
                        <i class="bi bi-info-circle me-2"></i>Se enviará un correo para establecer la contraseña.
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label class="form-label fw-semibold d-block">Estatus</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="activo" id="swActivo" <?= (isset($usuario['activo']) && !$usuario['activo']) ? '' : 'checked' ?>>
                        <label class="form-check-label" for="swActivo">Activo</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold d-block">Autorización</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="autorizado" id="swAutorizado" <?= (isset($usuario['autorizado']) && !$usuario['autorizado']) ? '' : 'checked' ?>>
                        <label class="form-check-label" for="swAutorizado">Autorizado</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary px-4 rounded-pill">
                    <i class="bi bi-save me-1"></i> Guardar Usuario
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
