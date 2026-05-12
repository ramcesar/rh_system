<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

verificarSesion();
$pageTitle = 'Log de Accesos';

$db = getDB();
$logs = $db->query("
    SELECT l.*, u.nombre as usuario_nombre
    FROM log_accesos l
    LEFT JOIN usuarios u ON l.usuario_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 500
")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="badge bg-secondary fs-6"><?= count($logs) ?> registro(s) — últimos 500</span>
    <div>
        <input type="search" class="form-control search-bar" id="searchInput" placeholder="Filtrar registros...">
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
            <div class="empty-state"><i class="bi bi-shield"></i><p>Sin registros de acceso.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 table-sm">
                <thead>
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Usuario</th>
                        <th>Acción</th>
                        <th>Descripción</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="small text-muted text-nowrap"><?= formatearFecha($log['created_at'], 'd/m/Y H:i:s') ?></td>
                        <td class="small fw-semibold"><?= limpiar($log['usuario_nombre'] ?? 'Sistema') ?></td>
                        <td>
                            <?php
                            $badgeColor = match(true) {
                                str_contains($log['accion'], 'login') && !str_contains($log['accion'], 'fallido') => 'success',
                                str_contains($log['accion'], 'fallido') => 'danger',
                                str_contains($log['accion'], 'eliminar') => 'danger',
                                str_contains($log['accion'], 'logout') => 'secondary',
                                str_contains($log['accion'], 'baja') => 'warning',
                                str_contains($log['accion'], 'reactivar') => 'info',
                                str_contains($log['accion'], 'reporte') => 'primary',
                                default => 'light text-dark'
                            };
                            ?>
                            <span class="badge bg-<?= $badgeColor ?>"><?= limpiar($log['accion']) ?></span>
                        </td>
                        <td class="small text-muted"><?= limpiar($log['descripcion'] ?: '—') ?></td>
                        <td class="small font-monospace"><?= limpiar($log['ip']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
