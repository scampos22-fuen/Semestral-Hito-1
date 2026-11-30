<?php
defined('ACCESO') or die('Acceso denegado');
/*
 * Tabla de pedidos compartida por principal-listado.php, buscar.php y
 * filtrar.php (antes cada página repetía su propia tabla).
 * Espera: $pedidos (filas de PedidoBD::buscar), $yo (usuario_actual()),
 *         $esPersonal (bool) y $caption (título de la tabla).
 * Todo dato que viene de la BD se imprime con sanear() (htmlspecialchars).
 */
?>
      <table class="eq04-tabla">
        <caption><?php echo sanear($caption); ?></caption>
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
<?php if (!$pedidos): ?>
          <tr><td colspan="9">No se encontraron pedidos.</td></tr>
<?php endif; ?>
<?php foreach ($pedidos as $p): ?>
<?php
    // Campo especial: teléfono (Para llevar) o mesa (Local)
    $contacto = $p["modalidad"] === "Para llevar"
        ? "tel. " . $p["telefono_contacto"]
        : "mesa " . $p["mesa"];
    $clase = in_array($p["estado"], ["Listo", "Entregado"], true)
        ? "eq04-insignia-disponible"
        : ($p["estado"] === "Cancelado" ? "eq04-insignia-agotado" : "eq04-insignia-alerta");
?>
          <tr<?php echo $p["prioridad"] === "urgente" ? ' class="eq04-fila-urgente"' : ''; ?>>
            <td><?php echo sanear($p["codigo"]); ?></td>
            <td><?php echo formatear_fecha($p["fecha"]); ?></td>
            <td><?php echo sanear($p["cliente"]); ?></td>
            <td><?php echo sanear((string) $p["detalle"]); ?></td>
            <td><?php echo sanear($p["modalidad"] . " (" . $contacto . ")"); ?></td>
            <td><?php echo sanear(substr($p["hora_retiro"], 0, 5)); ?></td>
            <td>
              <span class="<?php echo $clase; ?>"><?php echo sanear($p["estado"]); ?></span>
<?php if ($p["prioridad"] === "urgente"): ?>
              <span class="eq04-insignia-urgente">Urgente</span>
<?php endif; ?>
            </td>
            <td>$<?php echo number_format((float) $p["total"], 2); ?></td>
            <td class="eq04-acciones">
              <a href="principal-detalle.php?id=<?php echo (int) $p["id_pedido"]; ?>">Ver</a>
<?php if ($esPersonal): ?>
              <a href="principal-formulario.php?id=<?php echo (int) $p["id_pedido"]; ?>">Editar</a>
<?php endif; ?>
<?php if ($yo['rol'] === 'admin'): ?>
              <!-- Eliminar SIEMPRE por POST con confirmación, nunca con un enlace GET -->
              <form action="procesar-eliminar-pedido.php" method="post" class="eq04-form-en-linea"
                    onsubmit="return confirm('¿Eliminar el pedido <?php echo sanear($p["codigo"]); ?> y todo su detalle?');">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="id_pedido" value="<?php echo (int) $p["id_pedido"]; ?>">
                <button type="submit" class="eq04-boton-peligro">Eliminar</button>
              </form>
<?php endif; ?>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
