<?php

declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);
$rbac->requirePermission('users.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_user') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;

        if ($id > 0) {
            if ($password !== '') {
                $stmt = $pdo->prepare('UPDATE users SET name = :name, email = :email, password_hash = :password_hash, active = :active WHERE id = :id');
                $stmt->execute(['name' => $name, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_BCRYPT), 'active' => $active, 'id' => $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = :name, email = :email, active = :active WHERE id = :id');
                $stmt->execute(['name' => $name, 'email' => $email, 'active' => $active, 'id' => $id]);
            }
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, active) VALUES (:name, :email, :password_hash, :active)');
            $stmt->execute(['name' => $name, 'email' => $email, 'password_hash' => password_hash($password !== '' ? $password : 'Demo123!', PASSWORD_BCRYPT), 'active' => $active]);
            $id = (int) $pdo->lastInsertId();
        }

        flash('Usuario guardado.');
        redirect('/admin/users.php?user_id=' . $id);
    }

    if ($action === 'save_roles') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $roleIds = array_map('intval', $_POST['roles'] ?? []);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('DELETE FROM user_roles WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        $stmt = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
        foreach ($roleIds as $roleId) {
            $stmt->execute(['user_id' => $userId, 'role_id' => $roleId]);
        }
        $pdo->commit();

        flash('Roles del usuario actualizados.');
        redirect('/admin/users.php?user_id=' . $userId);
    }
}

$roles = $pdo->query('SELECT * FROM roles WHERE active = 1 ORDER BY name')->fetchAll();
$userSearch = trim((string) ($_GET['user_search'] ?? ''));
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

$isCreating = isset($_GET['user_id']) && (int) $_GET['user_id'] === 0;
$selectedUserId = (int) ($_GET['user_id'] ?? 0);
if (!$isCreating && $selectedUserId === 0 && isset($users[0])) {
    $selectedUserId = (int) $users[0]['id'];
}

$selectedUser = null;
if ($selectedUserId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $selectedUserId]);
    $selectedUser = $stmt->fetch() ?: null;
}

$selectedRoles = [];
if ($selectedUser) {
    $stmt = $pdo->prepare('SELECT role_id FROM user_roles WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $selectedUserId]);
    $selectedRoles = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$userListQuery = [
    'user_search' => $userSearch,
    'role_filter' => $selectedRoleFilter,
    'status' => $selectedStatusFilter,
    'user_page' => $userPage,
];

function users_admin_url(array $params): string
{
    return base_url('/admin/users.php?' . http_build_query($params));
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

render_header('Usuarios', $currentUser, $rbac);
?>
<div class="page-header card section-card">
    <div class="page-header-text">
        <h2>Usuarios</h2>
        <p>Administra usuarios, sus estados y asignacion de roles.</p>
    </div>
    <a class="btn" href="<?= e(users_admin_url(['user_id' => 0])) ?>">Nuevo usuario</a>
</div>

<form method="get" class="filters-card card section-card">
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
            <a class="btn secondary" href="<?= e(base_url('/admin/users.php')) ?>">Limpiar</a>
        </div>
    </div>
</form>

<div class="admin-section">
    <div class="list-card card section-card">
        <div class="list-card-header">
            <h3><?= (int) $totalUsers ?> usuarios</h3>
            <span class="muted text-sm">Pagina <?= (int) $userPage ?> de <?= (int) $totalUserPages ?></span>
        </div>
        <div class="list-card-toolbar">
            <strong><?= e($userSearch !== '' ? 'Resultados para "' . $userSearch . '"' : 'Todos los usuarios') ?></strong>
            <span><?= count($users) ?> mostrados</span>
        </div>
        <div class="list-card-body">
            <table>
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
                            <a class="btn secondary" href="<?= e(users_admin_url($userListQuery + ['user_id' => (int) $user['id']])) ?>">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                    <tr><td colspan="3" class="text-center muted empty-row">No se encontraron usuarios.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="list-card-footer">
            <span class="muted"><?= (int) $totalUsers ?> usuarios en total</span>
            <div class="btn-group">
                <?php if ($userPage > 1): ?>
                    <a class="btn secondary" href="<?= e(users_admin_url($userListQuery + ['user_id' => $selectedUserId, 'user_page' => $userPage - 1])) ?>">Anterior</a>
                <?php endif; ?>
                <?php if ($userPage < $totalUserPages): ?>
                    <a class="btn secondary" href="<?= e(users_admin_url($userListQuery + ['user_id' => $selectedUserId, 'user_page' => $userPage + 1])) ?>">Siguiente</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="section-stack">
        <?php if ($isCreating || $selectedUser): ?>
            <div class="editor-card card section-card">
                <div class="editor-card-header">
                    <h3><?= $isCreating ? 'Nuevo usuario' : 'Editar usuario' ?></h3>
                </div>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_user">
                    <input type="hidden" name="id" value="<?= e((string) ($selectedUser['id'] ?? 0)) ?>">
                    <div class="editor-card-body">
                        <div class="form-grid">
                            <label>Nombre <input name="name" value="<?= e($selectedUser['name'] ?? '') ?>" required></label>
                            <label>Email <input type="email" name="email" value="<?= e($selectedUser['email'] ?? '') ?>" required></label>
                            <label>Password <input type="password" name="password" placeholder="<?= $isCreating ? 'Obligatorio' : 'Dejar vacio para no cambiar' ?>"></label>
                            <div class="toggle-row">
                                <label class="toggle" for="toggle-active">
                                    <input type="checkbox" id="toggle-active" name="active" value="1" <?= !$selectedUser || (int) ($selectedUser['active'] ?? 1) === 1 ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                </label>
                                <span>Activo</span>
                            </div>
                        </div>
                    </div>
                    <div class="editor-card-footer">
                        <button type="submit" class="btn"><?= $isCreating ? 'Crear usuario' : 'Guardar cambios' ?></button>
                        <?php if (!$isCreating): ?>
                            <a class="btn secondary" href="<?= e(base_url('/admin/users.php')) ?>">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if ($selectedUser): ?>
                <div class="editor-card card section-card">
                    <div class="editor-card-header">
                        <h3>Roles de <?= e($selectedUser['name']) ?></h3>
                    </div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_roles">
                        <input type="hidden" name="user_id" value="<?= (int) $selectedUserId ?>">
                        <div class="editor-card-body">
                            <div class="role-grid">
                                <?php foreach ($roles as $role): ?>
                                    <label class="role-item">
                                        <input type="checkbox" name="roles[]" value="<?= (int) $role['id'] ?>" <?= in_array((int) $role['id'], $selectedRoles, true) ? 'checked' : '' ?>>
                                        <span><?= e($role['name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="editor-card-footer">
                            <button type="submit" class="btn">Guardar roles</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="editor-card card section-card">
                <div class="editor-card-header">
                    <h3>Nuevo usuario</h3>
                </div>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_user">
                    <input type="hidden" name="id" value="0">
                    <div class="editor-card-body">
                        <div class="form-grid">
                            <label>Nombre <input name="name" value="" required></label>
                            <label>Email <input type="email" name="email" value="" required></label>
                            <label>Password <input type="password" placeholder="Obligatorio" required></label>
                            <div class="toggle-row">
                                <label class="toggle" for="toggle-new-active">
                                    <input type="checkbox" id="toggle-new-active" name="active" value="1" checked>
                                    <span class="toggle-slider"></span>
                                </label>
                                <span>Activo</span>
                            </div>
                        </div>
                    </div>
                    <div class="editor-card-footer">
                        <button type="submit" class="btn">Crear usuario</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php render_footer(); ?>
