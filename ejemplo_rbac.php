<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

require_login($currentUser);

if (!$rbac instanceof Rbac) {
    http_response_code(401);
    exit('Sesion no iniciada.');
}

// EJEMPLO 1: restringir una vista completa.
$rbac->requirePermission('dashboard.view');

// EJEMPLO 2: validar permisos simples para mostrar acciones.
$puedeVerVentas = $rbac->has('sales.view');
$puedeCrearVentas = $rbac->has('sales.create');
$puedeEditarVentas = $rbac->has('sales.edit');

// EJEMPLO 3: listar reportes que el usuario puede ver.
$reportesVisibles = $rbac->reports('view');

// EJEMPLO 4: restringir un reporte puntual.
// Cambia el slug para probar otros reportes.
$reporteSlug = 'sales_summary';
$puedeVerReporte = $rbac->canReport($reporteSlug, 'view');
$puedeExportarReporte = $rbac->canReport($reporteSlug, 'export');
$puedeImprimirReporte = $rbac->canReport($reporteSlug, 'print');
$puedeFiltrarReporte = $rbac->canReport($reporteSlug, 'filter');

// EJEMPLO 5: bloquear fuerte antes de ejecutar la consulta real del reporte.
// Descomenta esta linea cuando este archivo sea una pantalla exclusiva del reporte.
// $rbac->requireReport($reporteSlug, 'view');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo RBAC simple</title>
    <link rel="stylesheet" href="<?= e(base_url('/assets/app.css')) ?>">
</head>
<body>
<main class="main">
    <section class="card">
        <h1>Demo RBAC simple</h1>
        <p class="muted">Usuario: <?= e($currentUser['name']) ?> / <?= e($currentUser['email']) ?></p>
    </section>

    <section class="card" style="margin-top:18px">
        <h2>Permisos simples</h2>
        <?php if ($puedeVerVentas): ?><span class="badge allow">Puede ver ventas</span><?php endif; ?>
        <?php if ($puedeCrearVentas): ?><button type="button">Crear venta</button><?php endif; ?>
        <?php if ($puedeEditarVentas): ?><button type="button" class="secondary">Editar venta</button><?php endif; ?>
    </section>

    <section class="card" style="margin-top:18px">
        <h2>Reportes visibles</h2>
        <?php foreach ($reportesVisibles as $reporte): ?>
            <p>
                <strong><?= e($reporte['name']) ?></strong><br>
                <a href="<?= e(base_url('/report.php?slug=' . $reporte['slug'])) ?>">Abrir reporte</a>
            </p>
        <?php endforeach; ?>
    </section>

    <section class="card" style="margin-top:18px">
        <h2>Acciones permitidas para <?= e($reporteSlug) ?></h2>
        <span class="badge <?= $puedeVerReporte ? 'allow' : 'deny' ?>">view</span>
        <span class="badge <?= $puedeExportarReporte ? 'allow' : 'deny' ?>">export</span>
        <span class="badge <?= $puedeImprimirReporte ? 'allow' : 'deny' ?>">print</span>
        <span class="badge <?= $puedeFiltrarReporte ? 'allow' : 'deny' ?>">filter</span>
    </section>

    <section class="card" style="margin-top:18px">
        <h2>Roles y permisos efectivos</h2>
        <h3>Roles</h3>
        <?php foreach ($rbac->roles() as $role): ?><span class="badge"><?= e($role['name']) ?></span><?php endforeach; ?>
        <h3>Permisos</h3>
        <?php foreach ($rbac->permissions() as $permission): ?><span class="badge allow"><?= e($permission) ?></span><?php endforeach; ?>
    </section>
</main>
</body>
</html>
