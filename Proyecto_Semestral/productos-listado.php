<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/ProductoBD.php';

// Cocina y admin ven los productos; solo admin los modifica
$yo = requerir_rol(ROLES_PERSONAL);
$esAdmin = $yo['rol'] === 'admin';

$titulo = "CafeTrack - Productos";
$descripcion = "Listado de productos del menú de CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";

// LISTAR desde la base de datos (JOIN con categorias)
// Orden elegido por el usuario: se valida con LISTA BLANCA (in_array)
$orden = isset($_GET['orden']) && is_string($_GET['orden'])
    && in_array($_GET['orden'], array_keys(ProductoBD::ORDENES), true) ? $_GET['orden'] : 'categoria';
$dir = isset($_GET['dir']) && is_string($_GET['dir'])
    && in_array($_GET['dir'], array_keys(ProductoBD::DIRECCIONES), true) ? $_GET['dir'] : 'asc';
$productos = ProductoBD::listar($orden, $dir);

// Enlace de encabezado: al pulsar la misma columna se invierte la dirección
$enlaceOrden = function (string $col, string $texto) use ($orden, $dir): string {
    $nuevaDir = ($col === $orden && $dir === 'asc') ? 'desc' : 'asc';
    $flecha = $col === $orden ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="?' . http_build_query(['orden' => $col, 'dir' => $nuevaDir]) . '">'
        . sanear($texto) . $flecha . '</a>';
};
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Productos del Menú</h2>
      <?php mostrar_mensajes(); ?>
<?php if ($esAdmin): ?>
      <p><a href="secundaria-formulario.php" class="eq04-boton-primario">Registrar producto</a></p>
<?php endif; ?>

      <table class="eq04-tabla">
        <caption>Productos activos (<?php echo count($productos); ?>)</caption>
        <thead>
          <tr>
            <th scope="col"><?php echo $enlaceOrden('nombre', 'Producto'); ?></th>
            <th scope="col"><?php echo $enlaceOrden('categoria', 'Categoría'); ?></th>
            <th scope="col"><?php echo $enlaceOrden('precio', 'Precio'); ?></th>
            <th scope="col"><?php echo $enlaceOrden('stock', 'Stock'); ?></th>
            <th scope="col">Alérgenos</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
<?php if (!$productos): ?>
          <tr><td colspan="6">No hay productos registrados.</td></tr>
<?php endif; ?>
<?php foreach ($productos as $p): ?>
          <tr>
            <td><?php echo sanear($p["nombre"]); ?></td>
            <td><?php echo sanear($p["categoria"]); ?></td>
            <td>$<?php echo number_format((float) $p["precio"], 2); ?></td>
            <td><?php echo (int) $p["stock"]; ?></td>
            <td><?php echo sanear($p["info_alergenos"]); ?></td>
            <td>
<?php if ($esAdmin): ?>
              <a href="secundaria-formulario.php?id=<?php echo (int) $p["id_producto"]; ?>">Editar</a>
              <!-- Eliminar SIEMPRE por POST con confirmación, nunca con un enlace GET -->
              <form action="procesar-eliminar-producto.php" method="post"
                    onsubmit="return confirm('¿Eliminar este producto?');" style="display:inline">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="id_producto" value="<?php echo (int) $p["id_producto"]; ?>">
                <button type="submit">Eliminar</button>
              </form>
<?php endif; ?>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
