<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/ProductoBD.php';
require_once __DIR__ . '/clases/Auditoria.php';

// Solo el administrador gestiona productos (verificado en cada petición)
requerir_rol(ROLES_ADMIN);

// Eliminar solo por POST: abrir esta URL con GET no borra nada
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('productos-listado.php');
}

if (!csrf_valido($_POST['csrf'] ?? null)) {
    $_SESSION['errores'] = ['Solicitud no válida. Recarga la página e intenta de nuevo.'];
    redirigir('productos-listado.php');
}

$id = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['errores'] = ['Producto no válido.'];
    redirigir('productos-listado.php');
}

try {
    if (ProductoBD::eliminar($id)) {
        Auditoria::registrar(Auditoria::ELIMINAR, 'productos', $id, 'Producto eliminado');
        $_SESSION['mensaje'] = 'Producto eliminado correctamente.';
    } else {
        $_SESSION['errores'] = ['El producto ya no existe.'];
    }
} catch (RuntimeException $e) {
    // Ej.: "No se puede eliminar: el producto tiene pedidos relacionados."
    $_SESSION['errores'] = [$e->getMessage()];
}
redirigir('productos-listado.php');
