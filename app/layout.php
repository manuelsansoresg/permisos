<?php

declare(strict_types=1);

function render_header(string $title, ?array $currentUser, ?Rbac $rbac): void
{
    $flash = flash();
    $cssVersion = is_file(__DIR__ . '/../public/assets/app.css') ? (string) filemtime(__DIR__ . '/../public/assets/app.css') : '1';
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | RBAC simple</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="<?= e(base_url('/assets/app.css?v=' . $cssVersion)) ?>">
        <style>
            .card,.section-card,.report-card{background:#fff!important;border:1px solid #dfe2e8!important;border-radius:14px!important;box-shadow:0 1px 3px rgba(0,0,0,.08),0 8px 24px rgba(27,31,36,.05)!important}.section-card,.report-card{padding:24px!important;margin-bottom:20px!important;overflow:hidden!important}.section-card>*:first-child,.report-card>*:first-child{margin-top:0}.section-card>*:last-child,.report-card>*:last-child{margin-bottom:0}.page-header.section-card{display:flex!important;align-items:flex-start!important;justify-content:space-between!important;gap:16px!important}.btn:not(.secondary):not(.danger){background:#0969da!important;border-color:#0969da!important;color:#fff!important}.btn.secondary{background:#fff!important;color:#1a1d21!important;border:1px solid #dfe2e8!important}.btn.danger{background:#cf222e!important;color:#fff!important}.reports-page .report-card{padding:28px!important}.list-card.section-card,.editor-card.section-card,.filters-card.section-card{padding:24px!important}
        </style>
    </head>
    <body>
    <div class="app-shell">
        <?php if ($currentUser && $rbac): ?>
            <aside class="sidebar">
                <a class="brand" href="<?= e(base_url('/index.php')) ?>">RBAC simple</a>
                <nav class="nav-block admin-nav">
                    <a href="<?= e(base_url('/index.php')) ?>">Dashboard</a>
                    <?php if ($rbac->has('users.manage')): ?><a href="<?= e(base_url('/admin/users.php')) ?>">Usuarios</a><?php endif; ?>
                    <?php if ($rbac->has('roles.manage')): ?><a href="<?= e(base_url('/admin/roles.php')) ?>">Roles</a><?php endif; ?>
                    <?php if ($rbac->has('permissions.manage')): ?><a href="<?= e(base_url('/admin/permissions.php')) ?>">Permisos</a><?php endif; ?>
                    <?php if ($rbac->has('reports.manage')): ?><a href="<?= e(base_url('/admin/reports.php')) ?>">Reportes</a><?php endif; ?>
                    <a href="<?= e(base_url('/reports.php')) ?>">Mis reportes</a>
                </nav>
            </aside>
        <?php endif; ?>

        <main class="main">
            <header class="topbar">
                <div>
                    <span class="eyebrow">Roles, permisos y reportes</span>
                    <h1><?= e($title) ?></h1>
                </div>
                <?php if ($currentUser): ?>
                    <div class="user-pill">
                        <span><?= e($currentUser['name']) ?></span>
                        <a href="<?= e(base_url('/logout.php')) ?>">Salir</a>
                    </div>
                <?php endif; ?>
            </header>

            <?php if ($flash): ?>
                <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
        </main>
    </div>
    </body>
    </html>
    <?php
}
