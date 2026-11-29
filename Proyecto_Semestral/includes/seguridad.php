<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/errores.php';
require_once __DIR__ . '/funciones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
 * Control de acceso en el SERVIDOR. Cada página o acción protegida llama a
 * requerir_rol() al inicio, en cada petición. Ocultar botones en el menú no
 * es suficiente: si alguien escribe la URL a mano, esta verificación lo frena.
 *
 * Roles (tabla roles): 'usuario' (cliente), 'cocina' y 'admin'.
 */
const ROLES_TODOS = ['usuario', 'cocina', 'admin'];
const ROLES_PERSONAL = ['cocina', 'admin'];
const ROLES_ADMIN = ['admin'];

// Datos del usuario con sesión iniciada, o null si es un visitante
function usuario_actual(): ?array
{
    if (empty($_SESSION['id_usuario'])) {
        return null;
    }
    return [
        'id'     => (int) $_SESSION['id_usuario'],
        'nombre' => (string) $_SESSION['usuario'],
        'rol'    => (string) $_SESSION['rol'],
    ];
}

function tiene_rol(array $roles): bool
{
    $u = usuario_actual();
    return $u !== null && in_array($u['rol'], $roles, true);
}

// Sin sesión -> al login. Con sesión pero sin el rol -> 403 Acceso denegado.
function requerir_rol(array $roles): array
{
    $u = usuario_actual();
    if ($u === null) {
        $_SESSION['errores'] = ['Debes iniciar sesión para acceder a esa página.'];
        redirigir('login.php');
    }
    if (!in_array($u['rol'], $roles, true)) {
        acceso_denegado();
    }
    return $u;
}

// Acciones que modifican datos (eliminar) SOLO por POST. Si alguien abre la
// URL con GET (un enlace, un <img src>, la barra de direcciones), no se borra
// nada: se responde 405 Method Not Allowed con un mensaje amigable.
function exigir_post(string $volver): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        return;
    }
    http_response_code(405);
    header('Allow: POST');
    $titulo = 'CafeTrack - Acción no permitida';
    $descripcion = 'Esta acción solo se permite mediante un formulario.';
    require __DIR__ . '/encabezado.php';
    echo '<main class="eq04-contenedor"><section class="eq04-seccion">'
        . '<h2>Acción no permitida</h2>'
        . '<p class="eq04-errores" role="alert">Por seguridad, los registros solo se eliminan con el botón '
        . '<strong>Eliminar</strong> del listado y después de confirmar. No se borró ningún dato.</p>'
        . '<p><a href="' . htmlspecialchars($volver, ENT_QUOTES, 'UTF-8') . '">Volver al listado</a></p>'
        . '</section></main>';
    require __DIR__ . '/pie.php';
    exit;
}

// Respuesta 403 con un mensaje genérico (sin detalles internos)
function acceso_denegado(): void
{
    http_response_code(403);
    $titulo = 'CafeTrack - Acceso denegado';
    $descripcion = 'No tienes permiso para realizar esta acción.';
    require __DIR__ . '/encabezado.php';
    echo '<main class="eq04-contenedor"><section class="eq04-seccion">'
        . '<h2>Acceso denegado</h2>'
        . '<p>Tu cuenta no tiene permiso para realizar esta acción.</p>'
        . '<p><a href="index.php">Volver al inicio</a></p>'
        . '</section></main>';
    require __DIR__ . '/pie.php';
    exit;
}
