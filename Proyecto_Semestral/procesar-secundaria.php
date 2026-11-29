<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/clases/Validador.php';
require_once __DIR__ . '/clases/ProductoBD.php';
require_once __DIR__ . '/clases/Categoria.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/Auditoria.php';

// Solo el administrador gestiona productos (verificado en cada petición)
requerir_rol(ROLES_ADMIN);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('secundaria-formulario.php');
}

// Si llega id_producto es una ACTUALIZACIÓN; si no, una INSERCIÓN
$id = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$volver = $id ? 'secundaria-formulario.php?id=' . $id : 'secundaria-formulario.php';

if (!csrf_valido($_POST['csrf'] ?? null)) {
    $_SESSION['errores'] = ['Solicitud no válida. Recarga la página e intenta de nuevo.'];
    redirigir($volver);
}

$nombre    = Validador::texto($_POST, 'nombre_producto');
$categoria = Validador::texto($_POST, 'categoria');
$precio    = Validador::texto($_POST, 'precio');
$stock     = Validador::texto($_POST, 'stock_inicial');
$alergenos = Validador::texto($_POST, 'info_alergenos');

// Primera capa: Validador (reutilizado del Hito #2)
$v = new Validador();
$v->requerido('Nombre', $nombre)->longitud('Nombre', $nombre, 3, 100);
$v->listaBlanca('Categoría', $categoria, Categoria::ids());   // solo categorías que existen en la BD
$v->regla('Precio', filter_var($precio, FILTER_VALIDATE_FLOAT) !== false
    && (float) $precio >= 0.50 && (float) $precio <= 20.00, 'El precio debe estar entre $0.50 y $20.00.');
$v->rango('Stock', $stock, 0, 200);
$v->requerido('Alérgenos', $alergenos)->longitud('Alérgenos', $alergenos, 1, 150);
$errores = $v->errores();

if (!$errores) {
    try {
        // Segunda capa: la clase Producto valida antes de tocar la BD
        $producto = new Producto((int) $categoria, $nombre, (float) $precio, (int) $stock, $alergenos);

        if ($id) {
            ProductoBD::actualizar($id, $producto);
            Auditoria::registrar(Auditoria::ACTUALIZAR, 'productos', $id, 'Producto: ' . $producto->getNombre());
            $_SESSION['mensaje'] = 'Producto actualizado correctamente.';
        } else {
            $idNuevo = ProductoBD::insertar($producto);
            Auditoria::registrar(Auditoria::INSERTAR, 'productos', $idNuevo, 'Producto: ' . $producto->getNombre());
            $_SESSION['mensaje'] = 'Producto registrado correctamente.';
        }
        redirigir('productos-listado.php');
    } catch (InvalidArgumentException | RuntimeException $e) {
        // Mensajes propios (validación o error traducido): seguros de mostrar
        $errores[] = $e->getMessage();
    }
}

$_SESSION['errores'] = $errores;
$_SESSION['old_producto'] = [
    'nombre_producto' => $nombre,
    'categoria'       => $categoria,
    'precio'          => $precio,
    'stock_inicial'   => $stock,
    'info_alergenos'  => $alergenos,
];
redirigir($volver);
