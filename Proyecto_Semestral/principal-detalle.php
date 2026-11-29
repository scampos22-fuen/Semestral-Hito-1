<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';

$yo = requerir_rol(ROLES_TODOS);

// El id llega por GET solo para CONSULTAR; se valida como entero
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pedido = $id ? PedidoBD::obtener($id) : null;
// Un cliente solo puede ver sus propios pedidos (se responde igual que si no existiera)
if ($pedido && $yo['rol'] === 'usuario' && (int) $pedido['id_usuario'] !== $yo['id']) {
    $pedido = null;
}
if (!$pedido) {
    $_SESSION["errores"] = ["El pedido solicitado no existe."];
    redirigir("principal-listado.php");
}

$total = array_sum(array_column($pedido["lineas"], "subtotal"));

$titulo = "CafeTrack - Detalle de Pedido";
$descripcion = "Detalle de un pedido individual en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Ficha Detallada del Pedido <?php echo sanear($pedido["codigo"]); ?></h2>

      <article>
        <h3>Información General</h3>
        <p><strong>Cliente:</strong> <?php echo sanear($pedido["cliente"]); ?></p>
        <p><strong>Cédula:</strong> <?php echo sanear($pedido["cedula"]); ?></p>
        <p><strong>Fecha del pedido:</strong> <?php echo formatear_fecha($pedido["fecha"]); ?></p>
        <p><strong>Modalidad:</strong> <?php echo sanear($pedido["modalidad"]); ?>
          <?php if ($pedido["modalidad"] === "Para llevar"): ?>
            (tel. <?php echo sanear($pedido["telefono_contacto"]); ?>)
          <?php else: ?>
            (mesa <?php echo (int) $pedido["mesa"]; ?>)
          <?php endif; ?>
        </p>
        <p><strong>Hora Programada de Retiro:</strong> <?php echo sanear(substr($pedido["hora_retiro"], 0, 5)); ?></p>
        <p><strong>Estado:</strong> <?php echo sanear($pedido["estado"]); ?></p>
        <p><strong>Alergias / Restricciones:</strong> <?php echo sanear($pedido["alergias"] ?? "") ?: "Ninguna"; ?></p>
      </article>

      <table class="eq04-tabla">
        <caption>Productos del pedido</caption>
        <thead>
          <tr><th scope="col">Producto</th><th scope="col">Cantidad</th><th scope="col">Precio</th><th scope="col">Subtotal</th></tr>
        </thead>
        <tbody>
<?php foreach ($pedido["lineas"] as $l): ?>
          <tr>
            <td><?php echo sanear($l["nombre"]); ?></td>
            <td><?php echo (int) $l["cantidad"]; ?></td>
            <td>$<?php echo number_format((float) $l["precio_unitario"], 2); ?></td>
            <td>$<?php echo number_format((float) $l["subtotal"], 2); ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
      <p><strong>Total a Pagar:</strong> $<?php echo number_format((float) $total, 2); ?></p>
      <p><a href="principal-listado.php">Volver al listado</a></p>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
