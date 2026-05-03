<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if ($currentUser) {
    redirect('/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (login_attempt($pdo, $email, $password)) {
        redirect('/index.php');
    }

    $error = 'Credenciales invalidas o usuario inactivo.';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Permisos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(base_url('/assets/app.css?v=' . (is_file(__DIR__ . '/assets/app.css') ? filemtime(__DIR__ . '/assets/app.css') : '1'))) ?>">
    <style>.card,.section-card{background:#fff!important;border:1px solid #dfe2e8!important;border-radius:14px!important;box-shadow:0 1px 3px rgba(0,0,0,.08),0 8px 24px rgba(27,31,36,.05)!important}.section-card{padding:24px!important}</style>
</head>
<body class="login-page">
    <section class="card section-card login-card">
        <span class="eyebrow">RBAC PHP puro</span>
        <h1>Ingresar</h1>
        <p class="muted">Demo: admin@demo.local / Demo123!</p>

        <?php if ($error): ?>
            <div class="flash error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <label>Email
                <input type="email" name="email" value="admin@demo.local" required>
            </label>
            <label>Password
                <input type="password" name="password" value="Demo123!" required>
            </label>
            <button type="submit">Entrar</button>
        </form>
    </section>
</body>
</html>
