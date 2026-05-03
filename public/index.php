<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);

render_header('Dashboard', $currentUser, $rbac);
?>
<section class="grid three dashboard-grid">
    <div class="card section-card metric-card">
        <div class="card-content">
            <h2>Roles activos</h2>
            <div class="badge-row">
                <?php foreach ($rbac->roles() as $role): ?>
                    <span class="badge"><?= e($role['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="card section-card metric-card">
        <div class="card-content">
            <h2>Permisos</h2>
            <p><?= count($rbac->permissions()) ?> permisos asignados por rol.</p>
        </div>
    </div>
    <div class="card section-card metric-card">
        <div class="card-content">
            <h2>Reportes</h2>
            <p><?= count($rbac->reports('view')) ?> reportes visibles.</p>
        </div>
    </div>
</section>

<section class="grid two spaced-section">
    <div class="card section-card">
        <div class="card-content">
            <h2>Permisos del usuario</h2>
            <div class="badge-row">
                <?php foreach ($rbac->permissions() as $permission): ?>
                    <span class="badge allow"><?= e($permission) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="card section-card">
        <div class="card-content">
            <h2>Acciones demo</h2>
            <div class="badge-row">
                <?php if ($rbac->has('sales.view')): ?><span class="badge allow">Puede ver ventas</span><?php endif; ?>
                <?php if ($rbac->has('sales.create')): ?><span class="badge allow">Puede crear ventas</span><?php endif; ?>
                <?php if ($rbac->has('sales.edit')): ?><span class="badge allow">Puede editar ventas</span><?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php render_footer(); ?>
