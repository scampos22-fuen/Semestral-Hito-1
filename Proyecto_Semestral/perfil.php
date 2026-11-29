<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/UsuarioBD.php';

// Cualquier usuario con sesión ve SU propio perfil (el id sale de la sesión,
// nunca de la URL, para que nadie pueda ver el perfil de otro)
$yo = requerir_rol(ROLES_TODOS);
$cuenta = UsuarioBD::obtener($yo['id']);

$titulo = "CafeTrack - Perfil de Usuario";
$descripcion = "Perfil de usuario en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Perfil del Usuario</h2>

      <article>
        <h3>Datos de la Cuenta</h3>
        <p><strong>Nombre:</strong> <?php echo sanear($cuenta["nombre"]); ?></p>
        <p><strong>Cédula:</strong> <?php echo sanear($cuenta["cedula"]); ?></p>
        <p><strong>Correo Electrónico:</strong> <?php echo sanear($cuenta["correo"]); ?></p>
        <p><strong>Rol:</strong> <?php echo sanear($cuenta["rol_descripcion"]); ?></p>
        <p><strong>Miembro desde:</strong> <?php echo formatear_fecha($cuenta["creado_en"]); ?></p>
      </article>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
