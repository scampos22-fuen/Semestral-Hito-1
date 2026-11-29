<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';

// Cualquier usuario con sesión; el cliente solo ve SUS pedidos
$yo = requerir_rol(ROLES_TODOS);
$esPersonal = in_array($yo['rol'], ROLES_PERSONAL, true);

$titulo = "CafeTrack - Pedidos";
$descripcion = "Listado e historial de pedidos en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";

// Datos reales desde MySQL (antes: config/datos_demo.php).
// La paginación sigue usando paginar() del Hito #2; pasarla a
// LIMIT/OFFSET en SQL corresponde a la Prioridad 4.
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$res = paginar(PedidoBD::listar($esPersonal ? null : $yo['id']), $pagina, 5);
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Historial de Pedidos</h2>
      <?php mostrar_mensajes(); ?>
      <p><a href="principal-formulario.php" class="eq04-boton-primario">Realizar pedido</a></p>

      <table class="eq04-tabla">
        <caption>Pedidos registrados (<?php echo $res["total"]; ?>)</caption>
        <thead>
          <tr>
            <th scope="col"># Pedido</th>
            <th scope="col">Fecha / Hora</th>
            <th scope="col">Cliente</th>
            <th scope="col">Detalle</th>
            <th scope="col">Modalidad</th>
            <th scope="col">Retiro</th>
            <th scope="col">Estado</th>
            <th scope="col">Total</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
<?php if (!$res["items"]): ?>
          <tr><td colspan="9">No hay pedidos registrados.</td></tr>
<?php endif; ?>
<?php foreach ($res["items"] as $p): ?>
<?php
    // Campo especial: teléfono (Para llevar) o mesa (Local)
    $contacto = $p["modalidad"] === "Para llevar"
        ? "tel. " . $p["telefono_contacto"]
        : "mesa " . $p["mesa"];
    $clase = in_array($p["estado"], ["Listo", "Entregado"], true)
        ? "eq04-insignia-disponible" : "eq04-insignia-alerta";
?>
          <tr>
            <td><?php echo sanear($p["codigo"]); ?></td>
            <td><?php echo formatear_fecha($p["fecha"]); ?></td>
            <td><?php echo sanear($p["cliente"]); ?></td>
            <td><?php echo sanear((string) $p["detalle"]); ?></td>
            <td><?php echo sanear($p["modalidad"] . " (" . $contacto . ")"); ?></td>
            <td><?php echo sanear(substr($p["hora_retiro"], 0, 5)); ?></td>
            <td><span class="<?php echo $clase; ?>"><?php echo sanear($p["estado"]); ?></span><?php echo $p["prioridad"] === "urgente" ? " <strong>(urgente)</strong>" : ""; ?></td>
            <td>$<?php echo number_format((float) $p["total"], 2); ?></td>
            <td>
              <a href="principal-detalle.php?id=<?php echo (int) $p["id_pedido"]; ?>">Ver</a>
<?php if ($esPersonal): ?>
              <a href="principal-formulario.php?id=<?php echo (int) $p["id_pedido"]; ?>">Editar</a>
<?php endif; ?>
<?php if ($yo['rol'] === 'admin'): ?>
              <!-- Eliminar SIEMPRE por POST con confirmación, nunca con un enlace GET -->
              <form action="procesar-eliminar-pedido.php" method="post"
                    onsubmit="return confirm('¿Eliminar el pedido <?php echo sanear($p["codigo"]); ?>?');" style="display:inline">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="id_pedido" value="<?php echo (int) $p["id_pedido"]; ?>">
                <button type="submit">Eliminar</button>
              </form>
<?php endif; ?>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>

<?php if ($res["total_paginas"] > 1): ?>
      <nav aria-label="Paginación">
<?php for ($i = 1; $i <= $res["total_paginas"]; $i++): ?>
        <?php if ($i === $res["pagina"]): ?><strong><?php echo $i; ?></strong><?php else: ?><a href="?pagina=<?php echo $i; ?>"><?php echo $i; ?></a><?php endif; ?>
<?php endfor; ?>
      </nav>
<?php endif; ?>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
