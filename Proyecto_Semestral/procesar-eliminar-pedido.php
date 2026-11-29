<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';
require_once __DIR__ . '/clases/Auditoria.php';

// Solo el administrador puede eliminar pedidos (verificado en cada petición)
requerir_rol(ROLES_ADMIN);

// Eliminar solo por POST: abrir esta URL con GET no borra nada (405)
exigir_post('principal-listado.php');

if (!csrf_valido($_POST['csrf'] ?? null)) {
    $_SESSION['errores'] = ['Solicitud no válida. Recarga la página e intenta de nuevo.'];
    redirigir('principal-listado.php');
}

$id = filter_input(INPUT_POST, 'id_pedido', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['errores'] = ['Pedido no válido.'];
    redirigir('principal-listado.php');
}

$pedido = PedidoBD::obtener($id);
if (!$pedido) {
    $_SESSION['errores'] = ['El pedido ya no existe.'];
    redirigir('principal-listado.php');
}

try {
    // Sus líneas de pedido_detalle se borran solas (ON DELETE CASCADE)
    if (PedidoBD::eliminar($id)) {
        Auditoria::registrar(Auditoria::ELIMINAR, 'pedidos', $id, 'Pedido ' . $pedido['codigo'] . ' eliminado (con su detalle)');
        $_SESSION['mensaje'] = 'Pedido ' . $pedido['codigo'] . ' eliminado correctamente.';
    } else {
        $_SESSION['errores'] = ['El pedido ya no existe.'];
    }
} catch (RuntimeException $e) {
    $_SESSION['errores'] = [$e->getMessage()];
}
redirigir('principal-listado.php');
