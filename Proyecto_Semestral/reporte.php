<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/Validador.php';
require_once __DIR__ . '/clases/PedidoBD.php';

// Reporte de ventas: solo el administrador
requerir_rol(ROLES_ADMIN);

// Fechas por GET (solo consultan, no modifican nada). Por defecto: el mes actual.
$desde = Validador::texto($_GET, 'desde') ?: date('Y-m-01');
$hasta = Validador::texto($_GET, 'hasta') ?: date('Y-m-t');

$v = new Validador();
$v->fecha('Desde', $desde)->fecha('Hasta', $hasta);
$v->regla('Rango', $desde <= $hasta, 'La fecha inicial no puede ser mayor que la final.');
$errores = $v->errores();

// CALL sp_resumen_ventas(:desde, :hasta) con parámetros preparados
$filas = $errores ? [] : PedidoBD::resumenVentas($desde, $hasta);
$granTotal = array_sum(array_column($filas, 'total'));

$titulo = "CafeTrack - Reporte de Ventas";
$descripcion = "Resumen de ventas por producto en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Reporte de Ventas por Producto</h2>
      <?php mostrar_errores($errores); ?>

      <form action="reporte.php" method="get" class="eq04-formulario">
        <fieldset class="eq04-fieldset">
          <legend class="eq04-legend">Rango de fechas</legend>
          <div class="eq04-grupo-campo">
            <label for="desde" class="eq04-label">Desde:</label>
            <input type="date" id="desde" name="desde" class="eq04-input" required value="<?php echo sanear($desde); ?>">
          </div>
          <div class="eq04-grupo-campo">
            <label for="hasta" class="eq04-label">Hasta:</label>
            <input type="date" id="hasta" name="hasta" class="eq04-input" required value="<?php echo sanear($hasta); ?>">
          </div>
        </fieldset>
        <button type="submit" class="eq04-boton-primario">Generar reporte</button>
      </form>

      <table class="eq04-tabla">
        <caption>Ventas sin pedidos cancelados (procedimiento sp_resumen_ventas)</caption>
        <thead>
          <tr>
            <th scope="col">Producto</th>
            <th scope="col">Categoría</th>
            <th scope="col">Pedidos</th>
            <th scope="col">Unidades</th>
            <th scope="col">Total</th>
          </tr>
        </thead>
        <tbody>
<?php if (!$filas): ?>
          <tr><td colspan="5">No hay ventas en el rango indicado.</td></tr>
<?php endif; ?>
<?php foreach ($filas as $f): ?>
          <tr>
            <td><?php echo sanear($f["producto"]); ?></td>
            <td><?php echo sanear($f["categoria"]); ?></td>
            <td><?php echo (int) $f["pedidos"]; ?></td>
            <td><?php echo (int) $f["unidades"]; ?></td>
            <td>$<?php echo number_format((float) $f["total"], 2); ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
      <p><strong>Total vendido:</strong> $<?php echo number_format((float) $granTotal, 2); ?></p>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
