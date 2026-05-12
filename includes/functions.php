<?php
// ============================================================
// FUNCIONES GLOBALES DEL SISTEMA
// ============================================================
require_once __DIR__ . '/../config/database.php';

// ============================================================
// SESIONES Y AUTENTICACIÓN
// ============================================================

function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_NONE) {
        // Compatibilidad con versiones anteriores a PHP 7.3
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => false,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        } else {
            session_set_cookie_params(0, '/; SameSite=Strict', '', false, true);
        }
        session_start();
    }
}

// ============================================================
// PROTECCIÓN CSRF
// ============================================================

function generarTokenCSRF() {
    iniciarSesionSegura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validarTokenCSRF($token) {
    iniciarSesionSegura();
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        registrarLog('intento_csrf', 'Posible ataque CSRF detectado');
        die('Error de validación de seguridad (CSRF). Por favor, intenta de nuevo.');
    }
    return true;
}

function inputCSRF() {
    echo '<input type="hidden" name="csrf_token" value="' . generarTokenCSRF() . '">';
}

function verificarSesion() {
    iniciarSesionSegura();
    if (!usuarioLogueado()) {
        redirect(APP_URL . '/auth/login.php');
    }
    
    // Control de tiempo de inactividad
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        redirect(APP_URL . '/auth/login.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}

function usuarioLogueado() {
    iniciarSesionSegura();
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    // Control de sesión única
    $db = getDB();
    $stmt = $db->prepare("SELECT session_id FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $u = $stmt->fetch();

    if ($u && $u['session_id'] !== session_id()) {
        // La sesión ha sido invalidada por otro inicio de sesión
        session_destroy();
        return false;
    }

    return true;
}

function getUsuarioActual() {
    return [
        'id'     => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['usuario_nombre'] ?? '',
        'email'  => $_SESSION['usuario_email'] ?? '',
    ];
}

// ============================================================
// LOG DE ACCESOS
// ============================================================

function registrarLog($accion, $descripcion = '') {
    try {
        $db = getDB();
        $usuario = getUsuarioActual();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
        $stmt = $db->prepare("INSERT INTO log_accesos (usuario_id, accion, descripcion, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$usuario['id'], $accion, $descripcion, $ip]);
    } catch (Exception $e) {
        // Silencioso - no interrumpir flujo por error de log
    }
}

// ============================================================
// VALIDACIONES (CURP, RFC, EDAD)
// ============================================================

/**
 * Valida el formato de una CURP mexicana
 */
function validarCURP($curp) {
    $curp = strtoupper(trim($curp));
    if (strlen($curp) !== 18) return false;
    $regex = '/^[A-Z]{4}[0-9]{6}[H,M][A-Z]{5}[A-Z0-9]{2}$/';
    return preg_match($regex, $curp);
}

/**
 * Valida el formato de un RFC mexicano (Persona Física)
 */
function validarRFC($rfc) {
    $rfc = strtoupper(trim($rfc));
    // Personas físicas: 13 caracteres
    if (strlen($rfc) !== 13) return false;
    $regex = '/^[A-ZÑ&]{4}[0-9]{6}[A-Z0-9]{3}$/';
    return preg_match($regex, $rfc);
}

/**
 * Calcula la edad a partir de una fecha de nacimiento
 */
function calcularEdad($fecha_nacimiento) {
    if (empty($fecha_nacimiento) || $fecha_nacimiento === '0000-00-00') return 0;
    $nacimiento = new DateTime($fecha_nacimiento);
    $hoy = new DateTime();
    $edad = $hoy->diff($nacimiento);
    return $edad->y;
}

/**
 * Valida que la fecha de nacimiento sea coherente (ej. mayor de 18 años)
 */
function esMayorDeEdad($fecha_nacimiento, $minima = 18) {
    return calcularEdad($fecha_nacimiento) >= $minima;
}

// ============================================================
// HELPERS GENERALES
// ============================================================

function limpiar($valor) {
    return htmlspecialchars(strip_tags(trim($valor)), ENT_QUOTES, 'UTF-8');
}

function formatearFecha($fecha, $formato = 'd/m/Y') {
    if (empty($fecha) || $fecha === '0000-00-00') return '—';
    return date($formato, strtotime($fecha));
}

function formatearMonto($monto) {
    $monto = (float)($monto ?? 0);
    return '$' . number_format($monto, 2, '.', ',');
}

function formatearTamanio($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}

function badgeEstatus($estatus) {
    $badges = [
        'aspirante' => '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Aspirante</span>',
        'activo'    => '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Activo</span>',
        'baja'      => '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Baja</span>',
    ];
    return $badges[$estatus] ?? '<span class="badge bg-secondary">' . limpiar($estatus) . '</span>';
}

function nombreCompleto($persona) {
    return trim($persona['nombre'] . ' ' . $persona['apellido_paterno'] . ' ' . ($persona['apellido_materno'] ?? ''));
}

// ============================================================
// SUBIDA DE ARCHIVOS
// ============================================================

function subirDocumento($archivo, $persona_id) {
    if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error al subir el archivo.'];
    }
    if ($archivo['size'] > UPLOAD_MAX_SIZE) {
        return ['error' => 'El archivo supera el tamaño máximo de 5MB.'];
    }
    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED_EXT)) {
        return ['error' => 'Formato no permitido. Solo PDF, JPG y PNG.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, UPLOAD_ALLOWED_TYPES)) {
        return ['error' => 'Tipo de archivo no permitido.'];
    }
    $carpeta = UPLOAD_DOCS_PATH . $persona_id . '/';
    if (!is_dir($carpeta)) mkdir($carpeta, 0755, true);
    $nombre_archivo = uniqid('doc_', true) . '.' . $ext;
    $ruta_destino = $carpeta . $nombre_archivo;
    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        return ['error' => 'No se pudo guardar el archivo.'];
    }
    return [
        'nombre_original' => $archivo['name'],
        'nombre_archivo'  => $nombre_archivo,
        'ruta'            => 'uploads/documentos/' . $persona_id . '/' . $nombre_archivo,
        'tipo_mime'       => $mime,
        'tamanio'         => $archivo['size'],
    ];
}

function subirFoto($archivo, $persona_id) {
    if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error al subir la foto.'];
    }
    if ($archivo['size'] > UPLOAD_FOTO_MAX_SIZE) {
        return ['error' => 'La foto supera el tamaño máximo de 2MB.'];
    }
    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
        return ['error' => 'Solo se permiten fotos en formato JPG o PNG.'];
    }
    
    // Verificación de MIME type para mayor seguridad
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ['image/jpeg', 'image/png'])) {
        return ['error' => 'Tipo de imagen no permitido.'];
    }

    if (!is_dir(UPLOAD_FOTOS_PATH)) mkdir(UPLOAD_FOTOS_PATH, 0755, true);
    $nombre_archivo = 'foto_' . $persona_id . '_' . time() . '.' . $ext;
    $ruta_destino = UPLOAD_FOTOS_PATH . $nombre_archivo;
    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        return ['error' => 'No se pudo guardar la foto.'];
    }
    return ['nombre_archivo' => $nombre_archivo, 'ruta' => 'uploads/fotos/' . $nombre_archivo];
}

// ============================================================
// FUNCIONES DE CONSULTA COMUNES
// ============================================================

function getDepartamentos($soloActivos = true) {
    $db = getDB();
    $sql = "SELECT * FROM departamentos" . ($soloActivos ? " WHERE activo = 1" : "") . " ORDER BY nombre";
    return $db->query($sql)->fetchAll();
}

function getPuestos($departamento_id = null, $soloActivos = true) {
    $db = getDB();
    $sql = "SELECT p.*, d.nombre as departamento_nombre FROM puestos p LEFT JOIN departamentos d ON p.departamento_id = d.id WHERE 1=1";
    $params = [];
    if ($soloActivos) { $sql .= " AND p.activo = 1"; }
    if ($departamento_id) { $sql .= " AND p.departamento_id = ?"; $params[] = $departamento_id; }
    $sql .= " ORDER BY p.nombre";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getCategoriasDocumentos() {
    $db = getDB();
    return $db->query("SELECT * FROM categorias_documentos WHERE activo = 1 ORDER BY nombre")->fetchAll();
}

function getPersona($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT p.*, hl.departamento_id, hl.puesto_id, hl.tipo_contrato, hl.salario, hl.fecha_ingreso, hl.fecha_baja, hl.motivo_baja, hl.id as historial_id,
        d.nombre as departamento_nombre, pu.nombre as puesto_nombre
        FROM personas p
        LEFT JOIN historial_laboral hl ON hl.persona_id = p.id AND hl.activo = 1
        LEFT JOIN departamentos d ON hl.departamento_id = d.id
        LEFT JOIN puestos pu ON hl.puesto_id = pu.id
        WHERE p.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function redirect($url) {
    header("Location: $url");
    exit;
}

// ============================================================
// ENVÍO DE CORREO (PHPMailer)
// ============================================================
function enviarCorreo($destinatario, $asunto, $cuerpo) {
    require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
    require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Configuración del Servidor
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->SMTPAutoTLS = false; // Forzar el uso de STARTTLS definido
        
        // Desactivar verificación de certificado SSL (útil para entornos locales sin CA bundle)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Destinatarios
        $mail->setFrom(SMTP_FROM, SMTP_NAME);
        $mail->addAddress($destinatario);

        // Contenido
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpo;
        $mail->AltBody = strip_tags($cuerpo);

        $mail->send();
        return true;
    } catch (PHPMailer\PHPMailer\Exception $e) {
        $errorMessage = "No se pudo enviar el correo. Mailer Error: {$mail->ErrorInfo}";
        registrarLog('error_correo', $errorMessage);
        return false;
    } catch (\Exception $e) {
        $errorMessage = "No se pudo enviar el correo. Exception: " . $e->getMessage();
        registrarLog('error_correo', $errorMessage);
        return false;
    }
}

function setFlash($tipo, $mensaje) {
    iniciarSesionSegura();
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function mostrarFlash() {
    $flash = getFlash();
    if ($flash) {
        $tipo = $flash['tipo'] === 'error' ? 'danger' : $flash['tipo'];
        echo "<div class='alert alert-{$tipo} alert-dismissible fade show' role='alert'>
            {$flash['mensaje']}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    }
}
