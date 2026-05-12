<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

iniciarSesionSegura();

if (usuarioLogueado()) {
    redirect(APP_URL . '/index.php');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');

    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($nombre)) $errors[] = 'El nombre es obligatorio.';
    if (empty($email)) $errors[] = 'El email es obligatorio.';
    if (empty($password)) $errors[] = 'La contraseña es obligatoria.';
    if ($password !== $confirm_password) $errors[] = 'Las contraseñas no coinciden.';
    if (strlen($password) < 6) $errors[] = 'La contraseña debe tener al menos 6 caracteres.';

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "El correo '$email' ya está registrado.";
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password, activo, autorizado) VALUES (?, ?, ?, 0, 0)");
        if ($stmt->execute([$nombre, $email, $hash])) {
            registrarLog('registro_usuario', "Nuevo registro pendiente: $email");
            
            // Enviar notificación al administrador
             $asunto = "Nuevo Usuario Pendiente de Autorización - Sistema RH";
             $logo_url = APP_URL . "/assets/img/gnsys-expansion.png";
             $cuerpo = "
                 <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                     <div style='text-align: center; background-color: #1a2a4a; padding: 20px; border-radius: 10px 10px 0 0;'>
                         <img src='$logo_url' alt='Logo' style='max-width: 200px; height: auto;'>
                     </div>
                     <div style='padding: 30px; background-color: #ffffff;'>
                         <h2 style='color: #333; margin-top: 0;'>Nuevo Registro de Usuario</h2>
                         <p style='color: #666; line-height: 1.6;'>Un nuevo usuario se ha registrado y requiere tu autorización para acceder al sistema:</p>
                         <ul style='color: #666; line-height: 1.6;'>
                             <li><strong>Nombre:</strong> $nombre</li>
                             <li><strong>Correo:</strong> $email</li>
                             <li><strong>Fecha:</strong> " . date('d/m/Y H:i') . "</li>
                         </ul>
                         <div style='text-align: center; margin: 35px 0;'>
                             <a href='" . APP_URL . "/modules/usuarios/index.php' style='background-color: #2c4a7c; color: white; padding: 14px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>Gestionar Usuarios</a>
                         </div>
                     </div>
                 </div>
             ";
            
            // Se envía al administrador (usando el correo configurado en SMTP_USER como destinatario de aviso)
            enviarCorreo(SMTP_USER, $asunto, $cuerpo);
            
            $success = true;
        } else {
            $errors[] = 'Error al registrar el usuario. Inténtalo de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuario | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <link rel="shortcut icon" href="<?= APP_URL ?>/favicon.ico" type="image/x-icon">
    <style>
        body { background: linear-gradient(135deg, #0d6efd 0%, #003d99 100%); height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: white; border-radius: 1.5rem; box-shadow: 0 1rem 3rem rgba(0,0,0,.175); width: 100%; max-width: 450px; overflow: hidden; }
        .login-header { background: #f8f9fa; padding: 2rem; text-align: center; border-bottom: 1px solid #eee; }
        .login-body { padding: 2rem; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <div class="mb-2">
                <img src="<?= APP_URL ?>/assets/img/gnsys-expansion.png" alt="Logo" style="max-width: 150px; height: auto;">
            </div>
            <h3 class="fw-bold mb-0 text-primary"><?= APP_NAME ?></h3>
            <p class="text-muted small mt-2 mb-0">Registro de Nuevo Usuario</p>
        </div>
        <div class="login-body">
            <?php if ($success): ?>
                <div class="alert alert-success text-center">
                    <i class="bi bi-check-circle fs-1 d-block mb-2"></i>
                    <h5>¡Registro Exitoso!</h5>
                    <p class="small mb-0">Tu cuenta ha sido creada y está <strong>pendiente de autorización</strong> por un administrador. Recibirás un correo cuando sea aprobada.</p>
                    <a href="login.php" class="btn btn-primary mt-3 rounded-pill px-4 w-100">Regresar al Login</a>
                </div>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?php inputCSRF(); ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Nombre Completo</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                            <input type="text" name="nombre" class="form-control border-start-0 bg-light" placeholder="Ej. Julio Ramos" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Correo Electrónico</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 bg-light" placeholder="ejemplo@gnsys.mx" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 bg-light" placeholder="Mínimo 6 caracteres" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Confirmar Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-shield-lock"></i></span>
                            <input type="password" name="confirm_password" class="form-control border-start-0 bg-light" placeholder="Repite tu contraseña" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3">
                        Registrarme
                    </button>
                    <div class="text-center">
                        <span class="text-muted small">¿Ya tienes cuenta?</span>
                        <a href="login.php" class="small text-decoration-none fw-bold ms-1">Inicia Sesión</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
