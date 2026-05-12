<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
$pageTitle = 'Gestión de Usuarios';

verificarSesion();
$db = getDB();

// --- Procesar acciones (Autorizar / Bloquear) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    $usuario_actual = getUsuarioActual();

    // No permitir auto-bloquearse
    if ($id === intval($usuario_actual['id'])) {
        setFlash('error', 'No puedes modificar tu propio estatus.');
    } else {
        if ($action === 'autorizar') {
            $db->prepare("UPDATE usuarios SET autorizado = 1, activo = 1 WHERE id = ?")->execute([$id]);
            registrarLog('autorizar_usuario', "Autorizó al usuario ID: $id");
            setFlash('success', 'Usuario autorizado correctamente.');
        } elseif ($action === 'bloquear') {
            $db->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?")->execute([$id]);
            registrarLog('bloquear_usuario', "Bloqueó al usuario ID: $id");
            setFlash('success', 'Usuario bloqueado correctamente.');
        } elseif ($action === 'desbloquear') {
            $db->prepare("UPDATE usuarios SET activo = 1 WHERE id = ?")->execute([$id]);
            registrarLog('desbloquear_usuario', "Desbloqueó al usuario ID: $id");
            setFlash('success', 'Usuario desbloqueado correctamente.');
        } elseif ($action === 'eliminar') {
            $db->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
            registrarLog('eliminar_usuario', "Eliminó al usuario ID: $id");
            setFlash('success', 'Usuario eliminado definitivamente.');
        }
    }
    redirect(APP_URL . '/modules/usuarios/index.php');
}

$usuarios = $db->query("SELECT * FROM usuarios ORDER BY created_at DESC")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-person-gear me-2"></i>Usuarios del Sistema</h4>
    <a href="<?= APP_URL ?>/modules/usuarios/form.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Nuevo Usuario
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Estatus</th>
                        <th>Autorización</th>
                        <th>Registrado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($u['foto']): ?>
                                    <img src="<?= APP_URL ?>/<?= limpiar($u['foto']) ?>" class="foto-empleado" alt="">
                                <?php else: ?>
                                    <div class="foto-placeholder"><?= strtoupper(substr($u['nombre'], 0, 1)) ?></div>
                                <?php endif; ?>
                                <span class="fw-semibold"><?= limpiar($u['nombre']) ?></span>
                            </div>
                        </td>
                        <td><?= limpiar($u['email']) ?></td>
                        <td>
                            <?php if ($u['activo']): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Bloqueado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($u['autorizado']): ?>
                                <span class="badge bg-info">Autorizado</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= formatearFecha($u['created_at']) ?></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <?php if (!$u['autorizado']): ?>
                                    <a href="?action=autorizar&id=<?= $u['id'] ?>" class="btn btn-outline-success" title="Autorizar acceso"><i class="bi bi-check-circle"></i></a>
                                <?php endif; ?>
                                
                                <?php if ($u['activo']): ?>
                                    <a href="?action=bloquear&id=<?= $u['id'] ?>" class="btn btn-outline-warning" title="Bloquear"><i class="bi bi-slash-circle"></i></a>
                                <?php else: ?>
                                    <a href="?action=desbloquear&id=<?= $u['id'] ?>" class="btn btn-outline-success" title="Desbloquear"><i class="bi bi-play-circle"></i></a>
                                <?php endif; ?>

                                <a href="<?= APP_URL ?>/modules/usuarios/form.php?id=<?= $u['id'] ?>" class="btn btn-outline-secondary" title="Editar"><i class="bi bi-pencil"></i></a>
                                
                                <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                                    <a href="?action=eliminar&id=<?= $u['id'] ?>" class="btn btn-outline-danger" title="Eliminar" onclick="return confirm('¿Eliminar permanentemente a este usuario?')"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
