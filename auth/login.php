<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

iniciarSesionSegura();

// Si ya está logueado, redirigir al dashboard
if (usuarioLogueado()) {
    redirect(APP_URL . '/index.php');
}

$error = '';
$timeout = isset($_GET['timeout']) ? true : false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf_token'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Por favor ingresa tu correo y contraseña.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($password, $usuario['password'])) {
                if (!$usuario['activo']) {
                    $error = 'Tu cuenta está bloqueada. Contacta al administrador.';
                } elseif (!$usuario['autorizado']) {
                    $error = 'Tu cuenta está pendiente de autorización.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['usuario_id']     = $usuario['id'];
                    $_SESSION['usuario_nombre'] = $usuario['nombre'];
                    $_SESSION['usuario_email']  = $usuario['email'];
                    $_SESSION['usuario_foto']   = $usuario['foto'] ?? null;
                    $_SESSION['last_activity']  = time();

                    // Registrar el nuevo ID de sesión para control de sesión única
                    $current_session_id = session_id();
                    $db->prepare("UPDATE usuarios SET session_id = ? WHERE id = ?")->execute([$current_session_id, $usuario['id']]);

                    registrarLog('login', 'Inicio de sesión exitoso');
                    redirect(APP_URL . '/index.php');
                }
            } else {
                $error = 'Correo o contraseña incorrectos.';
                registrarLog('login_fallido', "Intento fallido para: $email");
            }
        } catch (Exception $e) {
            $error = 'Error del sistema. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <link rel="shortcut icon" href="<?= APP_URL ?>/favicon.ico" type="image/x-icon">
    <style>
        body { background: linear-gradient(135deg, #1a2a4a 0%, #2c4a7c 100%); min-height: 100vh; }
        .login-card { max-width: 420px; border: none; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .login-header { background: linear-gradient(135deg, #1a2a4a, #2c4a7c); border-radius: 16px 16px 0 0; padding: 2rem; text-align: center; }
        .login-header .logo-icon { font-size: 3rem; color: #fff; }
        .form-control:focus { border-color: #2c4a7c; box-shadow: 0 0 0 0.2rem rgba(44,74,124,0.25); }
        .btn-login { background: linear-gradient(135deg, #1a2a4a, #2c4a7c); border: none; padding: 0.75rem; font-size: 1rem; letter-spacing: 0.5px; }
        .btn-login:hover { background: linear-gradient(135deg, #2c4a7c, #1a2a4a); }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card login-card">
                    <div class="login-header">
                        <div class="mb-3">
                            <img src="<?= APP_URL ?>/assets/img/gnsys-expansion.png" alt="Logo" style="max-width: 200px; height: auto;">
                        </div>
                        <h4 class="text-white mb-1"><?= APP_NAME ?></h4>
                        <p class="text-white-50 mb-0 small">Catálogo de Empleados</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($timeout): ?>
                            <div class="alert alert-warning"><i class="bi bi-clock me-1"></i>Tu sesión expiró por inactividad.</div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= limpiar($error) ?></div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <?php inputCSRF(); ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Correo electrónico</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" name="email" value="<?= limpiar($_POST['email'] ?? '') ?>" placeholder="correo@empresa.com" required autofocus>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" name="password" placeholder="••••••••" required id="inputPassword">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass()"><i class="bi bi-eye" id="eyeIcon"></i></button>
                                </div>
                                <div class="text-end mt-1">
                                    <a href="recuperar.php" class="small text-decoration-none">¿Olvidaste tu contraseña?</a>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-login btn-primary w-100 text-white rounded-3 mb-3">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesión
                            </button>
                            <div class="text-center">
                                <span class="text-muted small">¿No tienes cuenta?</span>
                                <a href="registro.php" class="small text-decoration-none fw-bold ms-1">Regístrate aquí</a>
                            </div>
                        </form>
                    </div>
                </div>
                <p class="text-center text-white-50 small mt-3"><?= APP_NAME ?> v<?= APP_VERSION ?></p>
            </div>
        </div>
    </div>
    <script>
        function togglePass() {
            const inp = document.getElementById('inputPassword');
            const ico = document.getElementById('eyeIcon');
            if (inp.type === 'password') { inp.type = 'text'; ico.className = 'bi bi-eye-slash'; }
            else { inp.type = 'password'; ico.className = 'bi bi-eye'; }
        }
    </script>
</body>
</html>
