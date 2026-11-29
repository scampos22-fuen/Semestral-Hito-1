<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/ProductoBD.php';
require_once __DIR__ . '/clases/Auditoria.php';

// Solo el administrador gestiona productos (verificado en cada petición)
requerir_rol(ROLES_ADMIN);

// Eliminar solo por POST: abrir esta URL con GET no borra nada (405)
exigir_post('productos-listado.php');

if (!csrf_valido($_POST['csrf'] ?? null)) {
    $_SESSION['errores'] = ['Solicitud no válida. Recarga la página e intenta de nuevo.'];
    redirigir('productos-listado.php');
}

$id = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['errores'] = ['Producto no válido.'];
    redirigir('productos-listado.php');
}

$producto = ProductoBD::obtener($id);
if (!$producto) {
    $_SESSION['errores'] = ['El producto ya no existe.'];
    redirigir('productos-listado.php');
}

// Registro con dependencias: se avisa ANTES de intentar el DELETE, con un
// mensaje amigable (la FK ON DELETE RESTRICT sigue protegiendo los datos).
$enPedidos = ProductoBD::contarPedidos($id);
if ($enPedidos > 0) {
    $_SESSION['errores'] = [sprintf(
        'No se puede eliminar "%s": aparece en %d %s. Para que no se pueda pedir, edítalo y deja su stock en 0 (se mostrará como Agotado).',
        $producto['nombre'], $enPedidos, $enPedidos === 1 ? 'pedido' : 'pedidos'
    )];
    redirigir('productos-listado.php');
}

try {
    if (ProductoBD::eliminar($id)) {
        Auditoria::registrar(Auditoria::ELIMINAR, 'productos', $id, 'Producto ' . $producto['nombre'] . ' eliminado');
        $_SESSION['mensaje'] = 'Producto "' . $producto['nombre'] . '" eliminado correctamente.';
    } else {
        $_SESSION['errores'] = ['El producto ya no existe.'];
    }
} catch (RuntimeException $e) {
    // Ej.: "No se puede eliminar: el producto tiene pedidos relacionados."
    $_SESSION['errores'] = [$e->getMessage()];
}
redirigir('productos-listado.php');
