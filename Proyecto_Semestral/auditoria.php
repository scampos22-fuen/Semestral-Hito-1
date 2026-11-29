<?php
define('ACCESO', true);
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/Auditoria.php';

// Solo el administrador revisa la auditoría
requerir_rol(ROLES_ADMIN);

$registros = Auditoria::ultimos(100);

$titulo = "CafeTrack - Auditoría";
$descripcion = "Registro de acciones de los usuarios en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Auditoría del Sistema</h2>

      <table class="eq04-tabla">
        <caption>Últimas <?php echo count($registros); ?> acciones registradas</caption>
        <thead>
          <tr>
            <th scope="col">Fecha / Hora</th>
            <th scope="col">Usuario</th>
            <th scope="col">Acción</th>
            <th scope="col">Tabla</th>
            <th scope="col">ID registro</th>
            <th scope="col">Detalle</th>
            <th scope="col">IP</th>
          </tr>
        </thead>
        <tbody>
<?php if (!$registros): ?>
          <tr><td colspan="7">Todavía no hay acciones registradas.</td></tr>
<?php endif; ?>
<?php foreach ($registros as $r): ?>
          <tr>
            <td><?php echo sanear($r["fecha_hora"]); ?></td>
            <td><?php echo sanear($r["usuario"]); ?></td>
            <td><?php echo sanear($r["accion"]); ?></td>
            <td><?php echo sanear($r["tabla_afectada"]); ?></td>
            <td><?php echo $r["id_registro"] !== null ? (int) $r["id_registro"] : "—"; ?></td>
            <td><?php echo sanear((string) $r["detalle"]); ?></td>
            <td><?php echo sanear((string) $r["ip"]); ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
