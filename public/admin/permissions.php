<?php

declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);
$rbac->requirePermission('permissions.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $data = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'slug' => trim((string) ($_POST['slug'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'active' => isset($_POST['active']) ? 1 : 0,
    ];

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE permissions SET name = :name, slug = :slug, description = :description, active = :active WHERE id = :id');
        $stmt->execute($data + ['id' => $id]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO permissions (name, slug, description, active) VALUES (:name, :slug, :description, :active)');
        $stmt->execute($data);
        $id = (int) $pdo->lastInsertId();
    }

    flash('Permiso guardado.');
    redirect('/admin/permissions.php?permission_id=' . $id);
}

$permissions = $pdo->query('SELECT * FROM permissions ORDER BY name')->fetchAll();
$selectedId = (int) ($_GET['permission_id'] ?? ($permissions[0]['id'] ?? 0));
$selected = null;

foreach ($permissions as $permission) {
    if ((int) $permission['id'] === $selectedId) {
        $selected = $permission;
        break;
    }
}

render_header('Permisos', $currentUser, $rbac);
?>
<div class="page-header card section-card">
    <div class="page-header-text">
        <h2>Permisos</h2>
        <p>Administra permisos del sistema.</p>
    </div>
    <a class="btn" href="<?= e(base_url('/admin/permissions.php?permission_id=0')) ?>">Nuevo permiso</a>
</div>

<div class="admin-section">
    <div class="list-card card section-card">
        <div class="list-card-header">
            <h3>Permisos</h3>
            <span class="muted text-sm"><?= count($permissions) ?> permisos</span>
        </div>
        <div class="list-card-body">
            <table>
                <thead><tr><th>Permiso</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($permissions as $permission): ?>
                    <?php $isSelected = (int) $permission['id'] === $selectedId; ?>
                    <tr class="<?= $isSelected ? 'selected' : '' ?>">
                        <td>
                            <strong class="item-title"><?= e($permission['name']) ?></strong>
                            <span class="muted text-sm"><?= e($permission['slug']) ?></span>
                        </td>
                        <td>
                            <?php if ((int) $permission['active'] === 1): ?>
                                <span class="badge allow">Activo</span>
                            <?php else: ?>
                                <span class="badge deny">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <a class="btn secondary" href="<?= e(base_url('/admin/permissions.php?permission_id=' . (int) $permission['id'])) ?>">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$permissions): ?>
                    <tr><td colspan="3" class="text-center muted empty-row">No hay permisos registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="editor-card card section-card">
        <?php if ($selected): ?>
            <div class="editor-card-header">
                <h3>Editar permiso</h3>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e((string) $selected['id']) ?>">
                <div class="editor-card-body">
                    <div class="form-grid">
                        <label>Nombre <input name="name" value="<?= e($selected['name']) ?>" required></label>
                        <label>Slug <input name="slug" value="<?= e($selected['slug']) ?>" placeholder="ventas.crear" required></label>
                        <label>Descripcion <textarea name="description" placeholder="Opcional"><?= e($selected['description'] ?? '') ?></textarea></label>
                        <div class="toggle-row">
                            <label class="toggle" for="perm-active-toggle">
                                <input type="checkbox" id="perm-active-toggle" name="active" value="1" <?= (int) $selected['active'] === 1 ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                            <span>Activo</span>
                        </div>
                    </div>
                </div>
                <div class="editor-card-footer">
                    <button type="submit" class="btn">Guardar cambios</button>
                    <a class="btn secondary" href="<?= e(base_url('/admin/permissions.php?permission_id=0')) ?>">Crear nuevo</a>
                </div>
            </form>
        <?php else: ?>
            <div class="editor-card-header">
                <h3>Nuevo permiso</h3>
            </div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="0">
                <div class="editor-card-body">
                    <div class="form-grid">
                        <label>Nombre <input name="name" value="" required></label>
                        <label>Slug <input name="slug" value="" placeholder="ventas.crear" required></label>
                        <label>Descripcion <textarea name="description" placeholder="Opcional"></textarea></label>
                        <div class="toggle-row">
                            <label class="toggle" for="perm-new-active">
                                <input type="checkbox" id="perm-new-active" name="active" value="1" checked>
                                <span class="toggle-slider"></span>
                            </label>
                            <span>Activo</span>
                        </div>
                    </div>
                </div>
                <div class="editor-card-footer">
                    <button type="submit" class="btn">Crear permiso</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php render_footer(); ?>
