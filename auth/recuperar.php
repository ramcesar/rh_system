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
$reset_link_debug = ''; // Para simulación en local

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');

    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $errors[] = 'El correo electrónico es obligatorio.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, nombre FROM usuarios WHERE email = ? AND activo = 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario) {
            $token = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $db->prepare("UPDATE usuarios SET token_recuperacion = ?, token_expira = ? WHERE id = ?");
            $stmt->execute([$token, $expira, $usuario['id']]);

            $link = APP_URL . "/auth/restablecer.php?token=" . $token;
            $logo_url = APP_URL . "/assets/img/gnsys-expansion.png";

            // Cuerpo del correo en HTML
            $asunto = "Recuperación de Contraseña - Sistema RH";
            $cuerpo = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                    <div style='text-align: center; background-color: #1a2a4a; padding: 20px; border-radius: 10px 10px 0 0;'>
                        <img src='$logo_url' alt='Logo' style='max-width: 200px; height: auto;'>
                    </div>
                    <div style='padding: 30px; background-color: #ffffff;'>
                        <h2 style='color: #333; margin-top: 0;'>Hola, " . $usuario['nombre'] . "</h2>
                        <p style='color: #666; line-height: 1.6;'>Recibimos una solicitud para restablecer la contraseña de tu cuenta asociada a este correo electrónico.</p>
                        <p style='color: #666; line-height: 1.6;'>Para continuar con el proceso, por favor haz clic en el siguiente botón:</p>
                        <div style='text-align: center; margin: 35px 0;'>
                            <a href='$link' style='background-color: #2c4a7c; color: white; padding: 14px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>Restablecer Contraseña</a>
                        </div>
                        <p style='color: #999; font-size: 13px; line-height: 1.6;'>Este enlace expirará automáticamente en <strong>1 hora</strong> por motivos de seguridad.</p>
                        <p style='color: #999; font-size: 13px; line-height: 1.6;'>Si tú no solicitaste este cambio, puedes ignorar este mensaje de forma segura; tu contraseña actual no se verá afectada.</p>
                    </div>
                    <div style='text-align: center; padding: 20px; background-color: #f8f9fa; border-radius: 0 0 10px 10px; border-top: 1px solid #eeeeee;'>
                        <p style='color: #999; font-size: 12px; margin: 0;'>&copy; " . date('Y') . " GNSYS Corporativo. Todos los derechos reservados.</p>
                    </div>
                </div>
            ";

            if (enviarCorreo($email, $asunto, $cuerpo)) {
                $success = true;
                registrarLog('solicitud_recuperacion_ok', "Enlace enviado a: $email");
            } else {
                $errors[] = "No se pudo enviar el correo. Por favor, contacta al administrador.";
            }
        } else {
            // Por seguridad, no decimos si el email existe o no
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña | <?= APP_NAME ?></title>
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
            <p class="text-muted small mt-2 mb-0">Recuperación de Contraseña</p>
        </div>
        <div class="login-body">
            <?php if ($success): ?>
                <div class="alert alert-info text-center">
                    <i class="bi bi-envelope-check fs-1 d-block mb-2"></i>
                    <h5>Solicitud Enviada</h5>
                    <p class="small mb-0">Si el correo electrónico está registrado y activo, recibirás un enlace para restablecer tu contraseña en unos minutos.</p>
                    
                    <?php if ($reset_link_debug): ?>
                        <div class="mt-3 p-2 bg-light border rounded small text-start">
                            <strong>Debug (Solo en local):</strong><br>
                            <a href="<?= $reset_link_debug ?>" class="text-break"><?= $reset_link_debug ?></a>
                        </div>
                    <?php endif; ?>

                    <a href="login.php" class="btn btn-primary mt-4 rounded-pill px-4 w-100">Regresar al Login</a>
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
                    <p class="small text-muted mb-4">Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.</p>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Correo Electrónico</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 bg-light" placeholder="ejemplo@gnsys.mx" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3">
                        Enviar Enlace
                    </button>
                    <div class="text-center">
                        <a href="login.php" class="small text-decoration-none fw-bold"><i class="bi bi-arrow-left me-1"></i>Regresar al Login</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
