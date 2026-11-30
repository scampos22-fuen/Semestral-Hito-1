<?php
define('ACCESO' , true);
require_once __DIR__ . '/clases/ProductoBD.php';

// Menú en vivo: productos activos leídos de MySQL (antes eran filas fijas
// escritas en el HTML del Hito #1). Página pública: solo lectura.
$productos = ProductoBD::listar('categoria', 'asc');

$titulo = "CafeTrack - Menú en Vivo e Inicio";
$descripcion = "CafeTrack - Menú en tiempo real y gestión de pedidos de la cafetería universitaria.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Disponibilidad de Almuerzos en Tiempo Real</h2>
      <?php mostrar_mensajes(); ?>
      <p>Evita filas revisando el inventario actualizado al instante por el personal de cocina.</p>

      <article>
        <h3>Menú del Día - Turno Almuerzo</h3>
        <p><strong>Horario de atención:</strong> <time datetime="07:00">07:00 AM</time> a <time datetime="19:00">07:00 PM</time></p>

        <table class="eq04-tabla">
          <caption>Platos Disponibles e Inventario en Vivo</caption>
          <thead>
            <tr>
              <th scope="col">Plato / Combo</th>
              <th scope="col">Categoría</th>
              <th scope="col">Precio ($)</th>
              <th scope="col">Disponibles</th>
              <th scope="col">Alérgenos (Req. Semana 5)</th>
              <th scope="col">Estado</th>
            </tr>
          </thead>
          <tbody>
<?php if (!$productos): ?>
            <tr><td colspan="6">Todavía no hay platos registrados.</td></tr>
<?php endif; ?>
<?php foreach ($productos as $p): ?>
<?php
    $stock = (int) $p["stock"];
    if ($stock === 0) {
        [$clase, $estado] = ["eq04-insignia-agotado", "Agotado"];
    } elseif ($stock <= 5) {
        [$clase, $estado] = ["eq04-insignia-alerta", "Últimas Unidades"];
    } else {
        [$clase, $estado] = ["eq04-insignia-disponible", "Disponible"];
    }
?>
            <tr>
              <td><?php echo sanear($p["nombre"]); ?></td>
              <td><?php echo sanear($p["categoria"]); ?></td>
              <td><?php echo number_format((float) $p["precio"], 2); ?></td>
              <td><?php echo $stock; ?> <?php echo $stock === 1 ? "ración" : "raciones"; ?></td>
              <td><?php echo sanear((string) $p["info_alergenos"]); ?></td>
              <td><span class="<?php echo $clase; ?>"><?php echo $estado; ?></span></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </article>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
