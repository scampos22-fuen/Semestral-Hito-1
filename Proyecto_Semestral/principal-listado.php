<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';

// Cualquier usuario con sesión; el cliente solo ve SUS pedidos
$yo = requerir_rol(ROLES_TODOS);
$esPersonal = in_array($yo['rol'], ROLES_PERSONAL, true);
$idCliente = $esPersonal ? null : $yo['id'];

// Paginación en SQL: primero se cuenta, luego se pide SOLO la página
// actual con LIMIT / OFFSET enteros (ya no se traen todas las filas).
$pag = calcular_paginacion(PedidoBD::contar([], $idCliente), pagina_solicitada(), 5);
$pedidos = PedidoBD::buscar([], $idCliente, $pag["limite"], $pag["offset"]);
$caption = "Pedidos registrados (" . $pag["total"] . ")";

$titulo = "CafeTrack - Pedidos";
$descripcion = "Listado e historial de pedidos en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Historial de Pedidos</h2>
      <?php mostrar_mensajes(); ?>
      <p class="eq04-acciones">
        <a href="principal-formulario.php" class="eq04-boton-primario">Realizar pedido</a>
        <a href="buscar.php">Buscar</a>
        <a href="filtrar.php">Filtrar</a>
      </p>

<?php require __DIR__ . "/includes/tabla_pedidos.php"; ?>
<?php mostrar_paginacion("principal-listado.php", [], $pag); ?>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
