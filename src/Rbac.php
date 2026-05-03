<?php

declare(strict_types=1);

final class Rbac
{
    private const SUPER_ADMIN_ROLE = 'admin';

    private PDO $pdo;
    private int $userId;
    private ?array $permissions = null;
    private ?array $roles = null;
    private ?bool $hasUserReportPermissions = null;

    public function __construct(PDO $pdo, int $userId)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function has(string $permissionSlug): bool
    {
        if ($this->hasRole(self::SUPER_ADMIN_ROLE)) {
            return true;
        }

        return in_array($permissionSlug, $this->permissions(), true);
    }

    public function requirePermission(string $permissionSlug): void
    {
        if ($this->has($permissionSlug)) {
            return;
        }

        $this->deny('No tenes permiso para acceder a esta seccion.');
    }

    public function canReport(string $reportSlug, string $actionSlug = 'view'): bool
    {
        if ($this->hasUserReportPermissions()) {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*)
                 FROM user_report_permissions urp
                 INNER JOIN reports re ON re.id = urp.report_id AND re.active = 1
                 INNER JOIN actions ac ON ac.id = urp.action_id AND ac.active = 1
                 WHERE urp.user_id = :user_id
                   AND urp.allowed = 1
                   AND re.slug = :report_slug
                   AND ac.slug = :action_slug'
            );
            $stmt->execute([
                'user_id' => $this->userId,
                'report_slug' => $reportSlug,
                'action_slug' => $actionSlug,
            ]);

            return (int) $stmt->fetchColumn() > 0;
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM user_roles ur
             INNER JOIN roles ro ON ro.id = ur.role_id AND ro.active = 1
             INNER JOIN report_permissions rp ON rp.role_id = ro.id AND rp.allowed = 1
             INNER JOIN reports re ON re.id = rp.report_id AND re.active = 1
             INNER JOIN actions ac ON ac.id = rp.action_id AND ac.active = 1
             WHERE ur.user_id = :user_id
               AND re.slug = :report_slug
               AND ac.slug = :action_slug'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'report_slug' => $reportSlug,
            'action_slug' => $actionSlug,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function requireReport(string $reportSlug, string $actionSlug = 'view'): void
    {
        if ($this->canReport($reportSlug, $actionSlug)) {
            return;
        }

        $this->deny('No tenes permiso para este reporte.');
    }

    public function reports(string $actionSlug = 'view'): array
    {
        if ($this->hasUserReportPermissions()) {
            $stmt = $this->pdo->prepare(
                'SELECT DISTINCT re.id, re.name, re.slug, re.description, re.query_base
                 FROM user_report_permissions urp
                 INNER JOIN reports re ON re.id = urp.report_id AND re.active = 1
                 INNER JOIN actions ac ON ac.id = urp.action_id AND ac.active = 1
                 WHERE urp.user_id = :user_id
                   AND urp.allowed = 1
                   AND ac.slug = :action_slug
                 ORDER BY re.name'
            );
            $stmt->execute([
                'user_id' => $this->userId,
                'action_slug' => $actionSlug,
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT re.id, re.name, re.slug, re.description, re.query_base
             FROM user_roles ur
             INNER JOIN roles ro ON ro.id = ur.role_id AND ro.active = 1
             INNER JOIN report_permissions rp ON rp.role_id = ro.id AND rp.allowed = 1
             INNER JOIN reports re ON re.id = rp.report_id AND re.active = 1
             INNER JOIN actions ac ON ac.id = rp.action_id AND ac.active = 1
             WHERE ur.user_id = :user_id
               AND ac.slug = :action_slug
             ORDER BY re.name'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'action_slug' => $actionSlug,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function reportActions(string $reportSlug): array
    {
        if ($this->hasUserReportPermissions()) {
            $stmt = $this->pdo->prepare(
                'SELECT DISTINCT ac.name, ac.slug, ac.description
                 FROM user_report_permissions urp
                 INNER JOIN reports re ON re.id = urp.report_id AND re.active = 1
                 INNER JOIN actions ac ON ac.id = urp.action_id AND ac.active = 1
                 WHERE urp.user_id = :user_id
                   AND urp.allowed = 1
                   AND re.slug = :report_slug
                 ORDER BY ac.id'
            );
            $stmt->execute([
                'user_id' => $this->userId,
                'report_slug' => $reportSlug,
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT ac.name, ac.slug, ac.description
             FROM user_roles ur
             INNER JOIN roles ro ON ro.id = ur.role_id AND ro.active = 1
             INNER JOIN report_permissions rp ON rp.role_id = ro.id AND rp.allowed = 1
             INNER JOIN reports re ON re.id = rp.report_id AND re.active = 1
             INNER JOIN actions ac ON ac.id = rp.action_id AND ac.active = 1
             WHERE ur.user_id = :user_id
               AND re.slug = :report_slug
             ORDER BY ac.id'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'report_slug' => $reportSlug,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function permissions(): array
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }

        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT p.slug
             FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id AND r.active = 1
             INNER JOIN role_permissions rp ON rp.role_id = r.id
             INNER JOIN permissions p ON p.id = rp.permission_id AND p.active = 1
             WHERE ur.user_id = :user_id
             ORDER BY p.slug'
        );
        $stmt->execute(['user_id' => $this->userId]);

        $this->permissions = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        return $this->permissions;
    }

    public function roles(): array
    {
        if ($this->roles !== null) {
            return $this->roles;
        }

        $stmt = $this->pdo->prepare(
            'SELECT r.id, r.name, r.slug
             FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id AND r.active = 1
             WHERE ur.user_id = :user_id
             ORDER BY r.name'
        );
        $stmt->execute(['user_id' => $this->userId]);

        $this->roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->roles;
    }

    private function hasRole(string $roleSlug): bool
    {
        foreach ($this->roles() as $role) {
            if (($role['slug'] ?? '') === $roleSlug) {
                return true;
            }
        }

        return false;
    }

    private function hasUserReportPermissions(): bool
    {
        if ($this->hasUserReportPermissions !== null) {
            return $this->hasUserReportPermissions;
        }

        try {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM user_report_permissions WHERE user_id = :user_id');
            $stmt->execute(['user_id' => $this->userId]);
            $this->hasUserReportPermissions = (int) $stmt->fetchColumn() > 0;
        } catch (PDOException) {
            $this->hasUserReportPermissions = false;
        }

        return $this->hasUserReportPermissions;
    }

    private function deny(string $message): void
    {
        http_response_code(403);

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }

        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $homeUrl = htmlspecialchars(base_url('/index.php'), ENT_QUOTES, 'UTF-8');
        $logoutUrl = htmlspecialchars(base_url('/logout.php'), ENT_QUOTES, 'UTF-8');
        $cssUrl = htmlspecialchars(base_url('/assets/app.css'), ENT_QUOTES, 'UTF-8');

        exit(<<<HTML
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sin permiso | RBAC simple</title>
    <link rel="stylesheet" href="{$cssUrl}">
</head>
<body>
    <main class="main" style="max-width:720px;margin:48px auto">
        <section class="card">
            <span class="eyebrow">Acceso denegado</span>
            <h1>Sin permiso</h1>
            <p>{$safeMessage}</p>
            <p class="actions">
                <a class="btn secondary" href="{$homeUrl}">Ir al inicio</a>
                <a class="btn" href="{$logoutUrl}">Cerrar sesion</a>
            </p>
        </section>
    </main>
</body>
</html>
HTML);
    }
}
