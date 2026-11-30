<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';

// Panel de cocina: solo personal de cocina y administrador
requerir_rol(ROLES_PERSONAL);

$cola = PedidoBD::colaCocina();

$titulo = "CafeTrack - Panel de Despacho Cocina";
$descripcion = "Panel de control de cocina y despacho para CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Gestión de Pedidos Recibidos</h2>
      <?php mostrar_mensajes(); ?>

      <table class="eq04-tabla">
        <caption>Cola de Preparación y Despacho (<?php echo count($cola); ?>) · urgentes primero, luego por hora de retiro</caption>
        <thead>
          <tr>
            <th scope="col">Prioridad</th>
            <th scope="col"># Orden</th>
            <th scope="col">Cliente</th>
            <th scope="col">Cédula</th>
            <th scope="col">Detalle</th>
            <th scope="col">Modalidad</th>
            <th scope="col">Hora Retiro</th>
            <th scope="col">Restricciones</th>
            <th scope="col">Estado</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
<?php if (!$cola): ?>
          <tr><td colspan="10">No hay pedidos pendientes.</td></tr>
<?php endif; ?>
<?php foreach ($cola as $p): ?>
<?php
    $contacto = $p["modalidad"] === "Para llevar" ? "tel. " . $p["telefono_contacto"] : "mesa " . $p["mesa"];
    $clase = $p["estado"] === "Listo" ? "eq04-insignia-disponible" : "eq04-insignia-alerta";
?>
          <tr<?php echo $p["prioridad"] === "urgente" ? ' class="eq04-fila-urgente"' : ''; ?>>
            <td><?php if ($p["prioridad"] === "urgente"): ?><strong class="eq04-insignia-urgente">URGENTE</strong><?php else: ?>Normal<?php endif; ?></td>
            <td><?php echo sanear($p["codigo"]); ?></td>
<?php /* El nombre se escapa con sanear(): "<u>Café</u> Express S.A." se ve como texto plano */ ?>
            <td><?php echo sanear($p["cliente"]); ?></td>
            <td><?php echo sanear($p["cedula"]); ?></td>
            <td><?php echo sanear((string) $p["detalle"]); ?></td>
            <td><?php echo sanear($p["modalidad"] . " (" . $contacto . ")"); ?></td>
            <td><?php echo sanear(substr($p["hora_retiro"], 0, 5)); ?></td>
            <td><?php echo sanear($p["alergias"] ?? "") ?: "Ninguna"; ?></td>
            <td><span class="<?php echo $clase; ?>"><?php echo sanear($p["estado"]); ?></span></td>
            <td><a href="principal-formulario.php?id=<?php echo (int) $p["id_pedido"]; ?>">Cambiar estado</a></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
