# RBAC simple en PHP puro

Esta version es intencionalmente simple: usuarios, roles, permisos y reportes. Nada de menus dinamicos, recursos jerarquicos ni overrides por usuario.

## Estructura nueva

Tablas principales:

- `users`: usuarios del sistema.
- `roles`: roles configurables.
- `permissions`: permisos generales del sistema.
- `role_permissions`: permisos asignados a cada rol.
- `user_roles`: roles asignados a cada usuario.
- `reports`: reportes disponibles.
- `actions`: acciones posibles para reportes.
- `report_permissions`: acciones permitidas por rol sobre cada reporte.
- `user_report_permissions`: acciones permitidas por usuario sobre cada reporte.

## Credenciales y base

El archivo `.env` usa:

```env
DB=permisos
USER=root
PASSWORD=tu_password
```

El SQL crea y usa la base `permisos`.

## Crear estructura

```bash
mysql -u root -p < database/schema_rbac.sql
```

El script borra las tablas anteriores relacionadas a este sistema y crea la estructura nueva.

## Levantar la app

```bash
php -S localhost:8000 -t public
```

Entrar a:

```txt
http://localhost:8000/login.php
```

Usuarios demo:

```txt
admin@demo.local / Demo123!
gerente@demo.local / Demo123!
vendedor@demo.local / Demo123!
auditor@demo.local / Demo123!
```

## Administracion disponible

- `/admin/users.php`: listar usuarios, crear usuarios, editar usuarios y asignar roles.
- `/admin/roles.php`: listar roles, crear roles, editar roles y asignar permisos.
- `/admin/permissions.php`: listar permisos, crear permisos y editarlos.
- `/admin/reports.php`: crear reportes y configurar acciones por usuario.
- `/reports.php`: ver reportes disponibles para el usuario logueado.
- `/report.php?slug=sales_summary`: abrir un reporte validando permiso.

## Flujo correcto

1. Crear permisos generales en `permissions`.
2. Crear roles en `roles`.
3. Asignar permisos a roles desde `role_permissions` o desde `/admin/roles.php`.
4. Crear usuarios en `users`.
5. Asignar roles a usuarios desde `user_roles` o desde `/admin/users.php`.
6. Crear reportes en `reports`.
7. Crear acciones en `actions`, por defecto vienen `view`, `export`, `print`, `filter`.
8. Configurar permisos de reportes por usuario en `user_report_permissions` desde `/admin/reports.php`.

## Permisos generales

Los permisos generales sirven para controlar pantallas o acciones normales del sistema.

Ejemplos incluidos:

```txt
dashboard.view
users.manage
roles.manage
permissions.manage
reports.manage
sales.view
sales.create
sales.edit
```

Uso en PHP:

```php
$rbac->requirePermission('users.manage');
```

Si el usuario no tiene ese permiso por alguno de sus roles, se corta la ejecucion con HTTP 403.

Para mostrar u ocultar botones:

```php
if ($rbac->has('sales.create')) {
    echo '<button>Crear venta</button>';
}
```

IMPORTANTE: ocultar el boton no alcanza. Tambien hay que validar en el endpoint que ejecuta la accion.

## Reportes

La tabla `reports` sigue esta idea:

```txt
reports
- id
- name
- slug
- description
- query_base
- active
```

El `slug` es el identificador estable del reporte. Ejemplo:

```txt
sales_summary
user_activity
low_inventory
audit_log
```

## Acciones de reportes

La tabla `actions` trae acciones reutilizables:

```txt
view
export
print
filter
```

La tabla `report_permissions` define permisos base por rol y `user_report_permissions` define permisos personalizados por usuario:

```txt
report_permissions
- id
- role_id
- report_id
- action_id
- allowed

user_report_permissions
- user_id
- report_id
- action_id
- allowed
```

Ejemplo conceptual:

```txt
Usuario gerente@demo.local + Reporte Resumen de ventas + export = permitido
Usuario vendedor@demo.local + Reporte Resumen de ventas + export = no permitido
```

## Clase `Rbac`

La clase esta en:

```txt
src/Rbac.php
```

Normalmente no la instancias manualmente porque `app/bootstrap.php` ya deja disponible `$rbac`.

Ejemplo base:

```php
require __DIR__ . '/app/bootstrap.php';

require_login($currentUser);

$rbac->requirePermission('dashboard.view');
```

## Metodos

### `has(string $permissionSlug): bool`

Pregunta si el usuario tiene un permiso general.

```php
if ($rbac->has('sales.edit')) {
    echo '<button>Editar venta</button>';
}
```

### `requirePermission(string $permissionSlug): void`

Bloquea una pantalla completa.

```php
$rbac->requirePermission('reports.manage');
```

### `canReport(string $reportSlug, string $actionSlug = 'view'): bool`

Pregunta si el usuario puede hacer una accion sobre un reporte.

```php
if ($rbac->canReport('sales_summary', 'export')) {
    echo '<button>Exportar</button>';
}
```

### `requireReport(string $reportSlug, string $actionSlug = 'view'): void`

Bloquea si el usuario no puede hacer esa accion sobre ese reporte.

```php
$rbac->requireReport('sales_summary', 'view');
```

### `reports(string $actionSlug = 'view'): array`

Devuelve los reportes permitidos para una accion.

```php
foreach ($rbac->reports('view') as $report) {
    echo $report['name'];
}
```

### `reportActions(string $reportSlug): array`

Devuelve las acciones permitidas para un reporte concreto.

```php
foreach ($rbac->reportActions('sales_summary') as $action) {
    echo $action['name'];
}
```

### `permissions(): array`

Devuelve los slugs de permisos generales del usuario.

```php
$permisos = $rbac->permissions();
```

### `roles(): array`

Devuelve los roles activos del usuario.

```php
$roles = $rbac->roles();
```

## Demo en raiz

Existe un archivo:

```txt
ejemplo_rbac.php
```

Muestra en un solo archivo:

- restringir una vista completa.
- validar permisos generales.
- listar reportes visibles.
- validar acciones de reportes.
- mostrar roles y permisos efectivos.

## Alta de un permiso nuevo

Ejemplo: queres permitir eliminar ventas.

1. Ir a `/admin/permissions.php`.
2. Crear permiso:

```txt
Nombre: Eliminar ventas
Slug: sales.delete
Descripcion: Puede eliminar ventas
Activo: si
```

3. Ir a `/admin/roles.php`.
4. Seleccionar el rol.
5. Marcar `sales.delete`.
6. En PHP:

```php
if ($rbac->has('sales.delete')) {
    echo '<button>Eliminar venta</button>';
}
```

7. En el endpoint real:

```php
$rbac->requirePermission('sales.delete');
```

## Alta de un reporte nuevo

1. Ir a `/admin/reports.php`.
2. Crear reporte:

```txt
Nombre: Reporte de clientes
Slug: customers_report
Descripcion: Clientes activos por periodo
Query base: SELECT * FROM customers WHERE active = 1
Activo: si
```

3. En la misma pantalla, elegir un rol.
4. Marcar acciones permitidas: `Ver`, `Exportar`, `Imprimir`, `Filtrar`.
5. Para abrirlo:

```txt
/report.php?slug=customers_report
```

6. Para validar en codigo:

```php
$rbac->requireReport('customers_report', 'view');

if ($rbac->canReport('customers_report', 'export')) {
    echo '<button>Exportar</button>';
}
```

## Regla de seguridad

La UI es comodidad, no seguridad. La seguridad real esta en backend.

Correcto:

```php
if ($rbac->has('sales.edit')) {
    echo '<button>Editar</button>';
}

// guardar_edicion.php
$rbac->requirePermission('sales.edit');
```

Lo mismo para reportes:

```php
if ($rbac->canReport('sales_summary', 'export')) {
    echo '<button>Exportar</button>';
}

// exportar_reporte.php
$rbac->requireReport('sales_summary', 'export');
```
