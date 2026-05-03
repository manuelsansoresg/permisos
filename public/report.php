<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';

require_login($currentUser);
assert($rbac instanceof Rbac);

$slug = trim((string) ($_GET['slug'] ?? ''));
$stmt = $pdo->prepare('SELECT * FROM reports WHERE slug = :slug AND active = 1 LIMIT 1');
$stmt->execute(['slug' => $slug]);
$report = $stmt->fetch();

if (!$report) {
    http_response_code(404);
    exit('Reporte no encontrado.');
}

$rbac->requireReport($slug, 'view');
$actions = $rbac->reportActions($slug);

render_header((string) $report['name'], $currentUser, $rbac);
?>
<section class="card section-card">
    <h2><?= e($report['name']) ?></h2>
    <p class="muted"><?= e($report['description']) ?></p>
    <div class="actions">
        <?php foreach ($actions as $action): ?>
            <button type="button" class="secondary"><?= e($action['name']) ?></button>
        <?php endforeach; ?>
    </div>
</section>

<section class="card section-card spaced-card">
    <h3>Query base demo</h3>
    <pre><?= e($report['query_base'] ?? 'Sin query base') ?></pre>
    <p class="muted">Aca conectas la consulta real. La autorizacion del reporte ya fue validada antes de llegar a esta seccion.</p>
</section>
<?php render_footer(); ?>
