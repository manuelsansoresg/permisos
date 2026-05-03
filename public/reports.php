<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);

render_header('Mis reportes', $currentUser, $rbac);
?>
<section class="card section-card">
    <h2>Reportes disponibles</h2>
    <table>
        <thead><tr><th>Reporte</th><th>Acciones permitidas</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rbac->reports('view') as $report): ?>
            <tr>
                <td><strong><?= e($report['name']) ?></strong><br><span class="muted"><?= e($report['description']) ?></span></td>
                <td>
                    <?php foreach ($rbac->reportActions((string) $report['slug']) as $action): ?>
                        <span class="badge allow"><?= e($action['name']) ?></span>
                    <?php endforeach; ?>
                </td>
                <td><a class="btn secondary" href="<?= e(base_url('/report.php?slug=' . $report['slug'])) ?>">Abrir</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php render_footer(); ?>
