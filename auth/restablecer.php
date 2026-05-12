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

$token = $_GET['token'] ?? '';

$db = getDB();
$stmt = $db->prepare("SELECT id, email FROM usuarios WHERE token_recuperacion = ? AND token_expira > NOW()");
$stmt->execute([$token]);
$usuario = $stmt->fetch();

if (!$usuario) {
    die('Error: El token de recuperación no es válido o ya ha expirado.');
}

$email = $usuario['email'];
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password)) $errors[] = 'La nueva contraseña es obligatoria.';
    if ($password !== $confirm_password) $errors[] = 'Las contraseñas no coinciden.';
    if (strlen($password) < 6) $errors[] = 'La contraseña debe tener al menos 6 caracteres.';

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("UPDATE usuarios SET password = ?, token_recuperacion = NULL, token_expira = NULL WHERE id = ?");
        if ($stmt->execute([$hash, $usuario['id']])) {
            registrarLog('restablecimiento_password', "Restableció su contraseña: $email");
            $success = true;
        } else {
            $errors[] = 'Error al actualizar la contraseña. Inténtalo de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña | <?= APP_NAME ?></title>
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
            <p class="text-muted small mt-2 mb-0">Nueva Contraseña</p>
        </div>
        <div class="login-body">
            <?php if ($success): ?>
                <div class="alert alert-success text-center">
                    <i class="bi bi-check-circle fs-1 d-block mb-2"></i>
                    <h5>¡Contraseña Actualizada!</h5>
                    <p class="small mb-0">Tu contraseña ha sido restablecida correctamente. Ya puedes iniciar sesión.</p>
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
                    <p class="small text-muted mb-4">Ingresa tu nueva contraseña para el correo <strong><?= limpiar($email) ?></strong>.</p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Nueva Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 bg-light" placeholder="Mínimo 6 caracteres" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Confirmar Nueva Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-shield-lock"></i></span>
                            <input type="password" name="confirm_password" class="form-control border-start-0 bg-light" placeholder="Repite tu contraseña" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3">
                        Actualizar Contraseña
                    </button>
                    <div class="text-center">
                        <a href="login.php" class="small text-decoration-none fw-bold"><i class="bi bi-arrow-left me-1"></i>Cancelar</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
