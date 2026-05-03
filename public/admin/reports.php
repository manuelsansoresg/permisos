<?php

declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);
$rbac->requirePermission('reports.manage');

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS user_report_permissions (
        user_id BIGINT UNSIGNED NOT NULL,
        report_id BIGINT UNSIGNED NOT NULL,
        action_id BIGINT UNSIGNED NOT NULL,
        allowed TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (user_id, report_id, action_id),
        CONSTRAINT fk_user_report_permissions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_user_report_permissions_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
        CONSTRAINT fk_user_report_permissions_action FOREIGN KEY (action_id) REFERENCES actions(id) ON DELETE CASCADE
    ) ENGINE=InnoDB'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_report') {
        $id = (int) ($_POST['id'] ?? 0);
        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'query_base' => trim((string) ($_POST['query_base'] ?? '')) ?: null,
            'active' => isset($_POST['active']) ? 1 : 0,
        ];

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE reports SET name = :name, slug = :slug, description = :description, query_base = :query_base, active = :active WHERE id = :id');
            $stmt->execute($data + ['id' => $id]);
            flash('Reporte guardado.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO reports (name, slug, description, query_base, active) VALUES (:name, :slug, :description, :query_base, :active)');
            $stmt->execute($data);
            $id = (int) $pdo->lastInsertId();
            flash('Reporte creado.');
        }
        redirect('/admin/reports.php?report_id=' . $id);
    }

    if ($action === 'save_report_permissions') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $allowed = $_POST['allowed'] ?? [];

        if ($userId <= 0) {
            flash('Selecciona un usuario antes de guardar.', 'error');
            redirect('/admin/reports.php');
        }

        $reportIds = array_map('intval', $pdo->query('SELECT id FROM reports')->fetchAll(PDO::FETCH_COLUMN));
        $actionIds = array_map('intval', $pdo->query('SELECT id FROM actions WHERE active = 1')->fetchAll(PDO::FETCH_COLUMN));

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('DELETE FROM user_report_permissions WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        $stmt = $pdo->prepare('INSERT INTO user_report_permissions (user_id, report_id, action_id, allowed) VALUES (:user_id, :report_id, :action_id, :allowed)');
        foreach ($reportIds as $reportId) {
            foreach ($actionIds as $actionId) {
                $stmt->execute([
                    'user_id' => $userId,
                    'report_id' => $reportId,
                    'action_id' => $actionId,
                    'allowed' => isset($allowed[$reportId][$actionId]) ? 1 : 0,
                ]);
            }
        }
        $pdo->commit();

        flash('Permisos de reportes guardados.');
        redirect('/admin/reports.php?user_id=' . $userId);
    }
}

$reports = $pdo->query('SELECT * FROM reports ORDER BY name')->fetchAll();
$actions = $pdo->query('SELECT * FROM actions WHERE active = 1 ORDER BY id')->fetchAll();
$roles = $pdo->query('SELECT * FROM roles WHERE active = 1 ORDER BY name')->fetchAll();

$selectedReportId = (int) ($_GET['report_id'] ?? ($reports[0]['id'] ?? 0));
$selectedReport = null;
foreach ($reports as $report) {
    if ((int) $report['id'] === $selectedReportId) {
        $selectedReport = $report;
        break;
    }
}

$userSearch = trim((string) ($_GET['user_search'] ?? ''));
$selectedUserId = (int) ($_GET['user_id'] ?? 0);
$selectedRoleFilter = (int) ($_GET['role_filter'] ?? 0);
$selectedStatusFilter = (string) ($_GET['status'] ?? 'active');
$userPage = max(1, (int) ($_GET['user_page'] ?? 1));
$usersPerPage = 15;
$userParams = [];
$userJoin = '';
$userWhere = 'WHERE 1 = 1';

if ($userSearch !== '') {
    $userWhere .= ' AND (u.name LIKE :search OR u.email LIKE :search)';
    $userParams['search'] = '%' . $userSearch . '%';
}
if ($selectedStatusFilter === 'active') {
    $userWhere .= ' AND u.active = 1';
} elseif ($selectedStatusFilter === 'inactive') {
    $userWhere .= ' AND u.active = 0';
} else {
    $selectedStatusFilter = 'all';
}
if ($selectedRoleFilter > 0) {
    $userJoin = 'INNER JOIN user_roles ur_filter ON ur_filter.user_id = u.id AND ur_filter.role_id = :role_filter';
    $userParams['role_filter'] = $selectedRoleFilter;
}

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT u.id) FROM users u {$userJoin} {$userWhere}");
$stmt->execute($userParams);
$totalUsers = (int) $stmt->fetchColumn();
$totalUserPages = max(1, (int) ceil($totalUsers / $usersPerPage));
$userPage = min($userPage, $totalUserPages);
$userOffset = ($userPage - 1) * $usersPerPage;

$stmt = $pdo->prepare(
    "SELECT u.id, u.name, u.email, u.active, GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS roles
     FROM users u
     {$userJoin}
     LEFT JOIN user_roles ur ON ur.user_id = u.id
     LEFT JOIN roles r ON r.id = ur.role_id AND r.active = 1
     {$userWhere}
     GROUP BY u.id, u.name, u.email, u.active
     ORDER BY u.name
     LIMIT {$usersPerPage} OFFSET {$userOffset}"
);
$stmt->execute($userParams);
$users = $stmt->fetchAll();

if ($selectedUserId === 0 && isset($users[0])) {
    $selectedUserId = (int) $users[0]['id'];
}

$selectedUser = null;
if ($selectedUserId > 0) {
    $stmt = $pdo->prepare(
        "SELECT u.id, u.name, u.email, u.active, GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS roles
         FROM users u
         LEFT JOIN user_roles ur ON ur.user_id = u.id
         LEFT JOIN roles r ON r.id = ur.role_id AND r.active = 1
         WHERE u.id = :user_id
         GROUP BY u.id, u.name, u.email, u.active
         LIMIT 1"
    );
    $stmt->execute(['user_id' => $selectedUserId]);
    $selectedUser = $stmt->fetch() ?: null;
}

$reportPermissions = [];
$hasCustomReportPermissions = false;
if ($selectedUser) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM user_report_permissions WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $selectedUserId]);
    $hasCustomReportPermissions = (int) $stmt->fetchColumn() > 0;

    if ($hasCustomReportPermissions) {
        $stmt = $pdo->prepare('SELECT report_id, action_id FROM user_report_permissions WHERE user_id = :user_id AND allowed = 1');
        $stmt->execute(['user_id' => $selectedUserId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT DISTINCT rp.report_id, rp.action_id
             FROM user_roles ur
             INNER JOIN roles ro ON ro.id = ur.role_id AND ro.active = 1
             INNER JOIN report_permissions rp ON rp.role_id = ro.id AND rp.allowed = 1
             WHERE ur.user_id = :user_id'
        );
        $stmt->execute(['user_id' => $selectedUserId]);
    }

    foreach ($stmt->fetchAll() as $row) {
        $reportPermissions[(int) $row['report_id']][(int) $row['action_id']] = true;
    }
}

$userListQuery = [
    'report_id' => $selectedReportId,
    'user_search' => $userSearch,
    'role_filter' => $selectedRoleFilter,
    'status' => $selectedStatusFilter,
    'user_page' => $userPage,
];

function reports_admin_url(array $params): string
{
    return base_url('/admin/reports.php?' . http_build_query($params));
}

function user_initials(string $name): string
{
    $parts = explode(' ', trim($name));
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $initials ?: '??';
}

render_header('Reportes', $currentUser, $rbac);
?>
<div class="page-header card section-card">
    <div class="page-header-text">
        <h2>Reportes</h2>
        <p>Configura reportes y permisos de acceso por usuario.</p>
    </div>
</div>

<div class="reports-admin-section reports-page">
    <div class="reports-top-grid">
        <div class="card report-card reports-list-card">
            <div class="report-card-header">
                <h3>Reportes</h3>
                <a class="btn" href="<?= e(base_url('/admin/reports.php?report_id=0&user_id=' . (int) $selectedUserId)) ?>">Nuevo reporte</a>
            </div>
            <div class="report-card-body report-list-scroll">
                <table class="report-table">
                    <thead><tr><th>Reporte</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($reports as $report): ?>
                        <?php $isReportSelected = (int) $report['id'] === $selectedReportId; ?>
                        <tr class="<?= $isReportSelected ? 'selected' : '' ?>">
                            <td>
                                <strong class="item-title"><?= e($report['name']) ?></strong>
                                <span class="muted text-sm"><?= e($report['slug']) ?></span>
                            </td>
                            <td>
                                <?php if ((int) $report['active'] === 1): ?>
                                    <span class="badge allow">Activo</span>
                                <?php else: ?>
                                    <span class="badge deny">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <a class="btn secondary" href="<?= e(reports_admin_url($userListQuery + ['report_id' => (int) $report['id']])) ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($selectedReport || isset($_GET['report_id']) && (int) $_GET['report_id'] === 0): ?>
            <div class="card report-card">
                <div class="report-card-header">
                    <h3><?= $selectedReport ? 'Editar reporte' : 'Nuevo reporte' ?></h3>
                </div>
                <form method="post" class="report-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_report">
                    <input type="hidden" name="id" value="<?= e((string) ($selectedReport['id'] ?? 0)) ?>">
                    <div class="report-card-body">
                        <div class="form-grid">
                            <label>Nombre <input name="name" value="<?= e($selectedReport['name'] ?? '') ?>" required></label>
                            <label>Slug <input name="slug" value="<?= e($selectedReport['slug'] ?? '') ?>" required></label>
                            <label>Descripcion <textarea name="description"><?= e($selectedReport['description'] ?? '') ?></textarea></label>
                            <label>Query base <textarea name="query_base" placeholder="Opcional"><?= e($selectedReport['query_base'] ?? '') ?></textarea></label>
                            <div class="toggle-row">
                                <label class="toggle" for="report-active-toggle">
                                    <input type="checkbox" id="report-active-toggle" name="active" value="1" <?= !$selectedReport || (int) $selectedReport['active'] === 1 ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                                <span>Activo</span>
                            </div>
                        </div>
                    </div>
                    <div class="report-form-actions">
                        <button type="submit" class="btn"><?= $selectedReport ? 'Guardar reporte' : 'Crear reporte' ?></button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>

    <div class="reports-flow">
        <div class="card report-card">
        <?php if ($selectedUser): ?>
            <div class="report-card-header split-header">
                <div class="inline-user compact">
                    <div class="user-avatar sm"><?= e(user_initials($selectedUser['name'])) ?></div>
                    <div>
                        <strong class="item-title"><?= e($selectedUser['name']) ?></strong>
                        <span class="muted text-sm"><?= e($selectedUser['email']) ?></span>
                    </div>
                </div>
                <?php if ($hasCustomReportPermissions): ?>
                    <span class="badge warning">Personalizado</span>
                <?php else: ?>
                    <span class="badge neutral">Heredado</span>
                <?php endif; ?>
            </div>
            <?php if (!$hasCustomReportPermissions): ?>
                <div class="notice-card">
                    <p class="text-sm">Este usuario usa permisos heredados de sus roles. Al guardar se personalizan.</p>
                </div>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_report_permissions">
                <input type="hidden" name="user_id" value="<?= (int) $selectedUserId ?>">
                <div class="report-card-body">
                    <div class="permission-matrix">
                        <table class="matrix-table">
                            <thead>
                                <tr>
                                    <th>Reporte</th>
                                    <?php foreach ($actions as $a): ?>
                                        <th><?= e($a['name']) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td>
                                        <strong class="item-title sm"><?= e($report['name']) ?></strong>
                                        <span class="muted text-sm"><?= e($report['slug']) ?></span>
                                    </td>
                                    <?php foreach ($actions as $a): ?>
                                        <td>
                                            <input type="checkbox"
                                                name="allowed[<?= (int) $report['id'] ?>][<?= (int) $a['id'] ?>]"
                                                value="1"
                                                <?= isset($reportPermissions[(int) $report['id']][(int) $a['id']]) ? 'checked' : '' ?>>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="report-form-actions">
                    <button type="submit" class="btn">Guardar permisos</button>
                </div>
            </form>
        <?php else: ?>
            <div class="report-card-header">
                <h3>Permisos de reportes</h3>
            </div>
            <div class="report-card-body">
                <div class="empty-state">
                    <h3>Selecciona un usuario</h3>
                    <p>Elegi un usuario del listado para configurar sus permisos de reportes.</p>
                </div>
            </div>
        <?php endif; ?>
        </div>

        <div class="card report-card">
            <div class="report-card-header">
                <h3><?= (int) $totalUsers ?> usuarios</h3>
                <span class="muted text-sm">Pagina <?= (int) $userPage ?> de <?= (int) $totalUserPages ?></span>
            </div>
            <div class="list-card-toolbar">
                <strong><?= e($userSearch !== '' ? 'Resultados para "' . $userSearch . '"' : 'Todos los usuarios') ?></strong>
            </div>
            <form method="get" class="filters-card card section-card embedded-filters">
                <div class="filters-row">
                    <div class="filter-field">
                        <label>Buscar</label>
                        <input type="search" name="user_search" value="<?= e($userSearch) ?>" placeholder="Nombre o email">
                    </div>
                    <div class="filter-field">
                        <label>Rol</label>
                        <select name="role_filter">
                            <option value="0">Todos</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= (int) $role['id'] ?>" <?= (int) $role['id'] === $selectedRoleFilter ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label>Estado</label>
                        <select name="status">
                            <option value="active" <?= $selectedStatusFilter === 'active' ? 'selected' : '' ?>>Activos</option>
                            <option value="inactive" <?= $selectedStatusFilter === 'inactive' ? 'selected' : '' ?>>Inactivos</option>
                            <option value="all" <?= $selectedStatusFilter === 'all' ? 'selected' : '' ?>>Todos</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit">Filtrar</button>
                        <a class="btn secondary" href="<?= e(reports_admin_url(['report_id' => $selectedReportId])) ?>">Limpiar</a>
                    </div>
                </div>
            </form>
            <div class="report-card-body">
                <table class="report-table">
                    <thead><tr><th>Usuario</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php $isSelected = (int) $user['id'] === $selectedUserId; ?>
                        <tr class="<?= $isSelected ? 'selected' : '' ?>">
                            <td>
                                <div class="inline-user">
                                    <div class="user-avatar sm"><?= e(user_initials($user['name'])) ?></div>
                                    <div>
                                        <strong class="item-title"><?= e($user['name']) ?></strong>
                                        <span class="muted text-sm"><?= e($user['email']) ?></span>
                                        <?php if (!empty($user['roles'])): ?>
                                            <br><span class="text-sm muted"><?= e($user['roles']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ((int) $user['active'] === 1): ?>
                                    <span class="badge allow">Activo</span>
                                <?php else: ?>
                                    <span class="badge deny">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <a class="btn secondary" href="<?= e(reports_admin_url($userListQuery + ['user_id' => (int) $user['id']])) ?>">Seleccionar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?>
                        <tr><td colspan="3" class="text-center muted empty-row">No se encontraron usuarios.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="report-form-actions">
                <span class="muted"><?= (int) $totalUsers ?> usuarios en total</span>
                <div class="btn-group">
                    <?php if ($userPage > 1): ?>
                        <a class="btn secondary" href="<?= e(reports_admin_url($userListQuery + ['user_id' => $selectedUserId, 'user_page' => $userPage - 1])) ?>">Anterior</a>
                    <?php endif; ?>
                    <?php if ($userPage < $totalUserPages): ?>
                        <a class="btn secondary" href="<?= e(reports_admin_url($userListQuery + ['user_id' => $selectedUserId, 'user_page' => $userPage + 1])) ?>">Siguiente</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>
<?php render_footer(); ?>
