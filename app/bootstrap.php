<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/Rbac.php';
require BASE_PATH . '/app/helpers.php';

load_env(BASE_PATH . '/.env');

session_name(env_value('SESSION_NAME', 'permisos_session'));
session_start();

$pdo = db();
$currentUser = current_user($pdo);
$rbac = $currentUser ? new Rbac($pdo, (int) $currentUser['id']) : null;
