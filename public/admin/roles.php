<?php

declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);
$rbac->requirePermission('roles.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_role') {
        $id = (int) ($_POST['id'] ?? 0);
        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'active' => isset($_POST['active']) ? 1 : 0,
        ];

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE roles SET name = :name, slug = :slug, description = :description, active = :active WHERE id = :id');
            $stmt->execute($data + ['id' => $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO roles (name, slug, description, active) VALUES (:name, :slug, :description, :active)');
            $stmt->execute($data);
            $id = (int) $pdo->lastInsertId();
        }

        flash('Rol guardado.');
        redirect('/admin/roles.php?role_id=' . $id);
    }

    if ($action === 'save_permissions') {
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $permissionIds = array_map('intval', $_POST['permissions'] ?? []);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
        $stmt->execute(['role_id' => $roleId]);

        $stmt = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)');
        foreach ($permissionIds as $permissionId) {
            $stmt->execute(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
        $pdo->commit();

        flash('Permisos del rol actualizados.');
        redirect('/admin/roles.php?role_id=' . $roleId);
    }
}

$roles = $pdo->query('SELECT * FROM roles ORDER BY name')->fetchAll();
$permissions = $pdo->query('SELECT * FROM permissions WHERE active = 1 ORDER BY name')->fetchAll();
$selectedRoleId = (int) ($_GET['role_id'] ?? ($roles[0]['id'] ?? 0));
$selectedRole = null;

foreach ($roles as $role) {
    if ((int) $role['id'] === $selectedRoleId) {
        $selectedRole = $role;
        break;
    }
}

$selectedPermissions = [];
if ($selectedRole) {
    $stmt = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = :role_id');
    $stmt->execute(['role_id' => $selectedRoleId]);
    $selectedPermissions = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

render_header('Roles', $currentUser, $rbac);
?>
<div class="page-header card section-card">
    <div class="page-header-text">
        <h2>Roles</h2>
        <p>Administra roles y sus permisos asociados.</p>
    </div>
    <a class="btn" href="<?= e(base_url('/admin/roles.php?role_id=0')) ?>">Nuevo rol</a>
</div>

<div class="admin-section">
    <div class="list-card card section-card">
        <div class="list-card-header">
            <h3>Roles</h3>
            <span class="muted text-sm"><?= count($roles) ?> roles</span>
        </div>
        <div class="list-card-body">
            <table>
                <thead><tr><th>Rol</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($roles as $role): ?>
                    <?php $isSelected = (int) $role['id'] === $selectedRoleId; ?>
                    <tr class="<?= $isSelected ? 'selected' : '' ?>">
                        <td>
                            <strong class="item-title"><?= e($role['name']) ?></strong>
                            <span class="muted text-sm"><?= e($role['slug']) ?></span>
                        </td>
                        <td>
                            <?php if ((int) $role['active'] === 1): ?>
                                <span class="badge allow">Activo</span>
                            <?php else: ?>
                                <span class="badge deny">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <a class="btn secondary" href="<?= e(base_url('/admin/roles.php?role_id=' . (int) $role['id'])) ?>">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$roles): ?>
                    <tr><td colspan="3" class="text-center muted empty-row">No hay roles registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="editor-card card section-card">
        <?php if ($selectedRole): ?>
            <div class="editor-card-header">
                <h3>Editar rol</h3>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_role">
                <input type="hidden" name="id" value="<?= e((string) $selectedRole['id']) ?>">
                <div class="editor-card-body">
                    <div class="form-grid">
                        <label>Nombre <input name="name" value="<?= e($selectedRole['name']) ?>" required></label>
                        <label>Slug <input name="slug" value="<?= e($selectedRole['slug']) ?>" required></label>
                        <label>Descripcion <textarea name="description"><?= e($selectedRole['description'] ?? '') ?></textarea></label>
                        <div class="toggle-row">
                            <label class="toggle" for="role-active-toggle">
                                <input type="checkbox" id="role-active-toggle" name="active" value="1" <?= (int) $selectedRole['active'] === 1 ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                            <span>Activo</span>
                        </div>
                    </div>
                </div>
                <div class="editor-card-footer">
                    <button type="submit" class="btn">Guardar cambios</button>
                    <a class="btn secondary" href="<?= e(base_url('/admin/roles.php?role_id=0')) ?>">Crear nuevo</a>
                </div>
            </form>
        <?php else: ?>
            <div class="editor-card-header">
                <h3>Nuevo rol</h3>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_role">
                <input type="hidden" name="id" value="0">
                <div class="editor-card-body">
                    <div class="form-grid">
                        <label>Nombre <input name="name" value="" required></label>
                        <label>Slug <input name="slug" value="" required></label>
                        <label>Descripcion <textarea name="description" placeholder="Opcional"></textarea></label>
                        <div class="toggle-row">
                            <label class="toggle" for="role-new-active">
                                <input type="checkbox" id="role-new-active" name="active" value="1" checked>
                                <span class="toggle-slider"></span>
                            </label>
                            <span>Activo</span>
                        </div>
                    </div>
                </div>
                <div class="editor-card-footer">
                    <button type="submit" class="btn">Crear rol</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($selectedRole): ?>
<div class="editor-card card section-card spaced-card">
    <div class="editor-card-header">
        <h3>Permisos del rol: <?= e($selectedRole['name']) ?></h3>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_permissions">
        <input type="hidden" name="role_id" value="<?= (int) $selectedRoleId ?>">
        <div class="editor-card-body">
            <div class="role-grid">
                <?php foreach ($permissions as $permission): ?>
                    <label class="role-item">
                        <input type="checkbox" name="permissions[]" value="<?= (int) $permission['id'] ?>" <?= in_array((int) $permission['id'], $selectedPermissions, true) ? 'checked' : '' ?>>
                        <span><?= e($permission['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!$permissions): ?>
                <p class="muted text-sm">No hay permisos disponibles.</p>
            <?php endif; ?>
        </div>
        <div class="editor-card-footer">
            <button type="submit" class="btn">Guardar permisos</button>
        </div>
    </form>
</div>
<?php endif; ?>
<?php render_footer(); ?>
