<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/clases/Auditoria.php';

// Cerrar sesión solo por POST con token CSRF (un enlace externo no puede cerrarla)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido($_POST['csrf'] ?? null)) {
    redirigir('index.php');
}

// Se audita ANTES de borrar la sesión (después ya no se sabe quién era)
if (!empty($_SESSION['id_usuario'])) {
    Auditoria::registrar(Auditoria::CIERRE_SESION, 'usuarios', (int) $_SESSION['id_usuario'], 'Cierre de sesión');
}

// 1. Vaciar las variables de sesión
$_SESSION = [];

// 2. Borrar la cookie de sesión del navegador
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3. Destruir la sesión en el servidor
session_destroy();

redirigir('login.php');
