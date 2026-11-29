<nav aria-label="Navegación principal">
  <ul class="eq04-nav-lista">
    <li><a href="index.php" class="eq04-nav-enlace">Menú en Vivo</a></li>
<?php if ($rol === "visitante"): ?>
    <li><a href="registro.php" class="eq04-nav-enlace">Registrarse</a></li>
    <li><a href="login.php" class="eq04-nav-enlace">Iniciar Sesión</a></li>
<?php endif; ?>
<?php /* El menú solo OCULTA enlaces; el permiso real se verifica en cada
            página con requerir_rol() (includes/seguridad.php). */ ?>
<?php if ($rol !== "visitante"): ?>
    <li><a href="principal-formulario.php" class="eq04-nav-enlace">Realizar Pedido</a></li>
    <li><a href="principal-listado.php" class="eq04-nav-enlace"><?php echo $rol === "usuario" ? "Mis Pedidos" : "Pedidos"; ?></a></li>
    <!-- Hito #3: buscar y filtrar consultan MySQL, por eso requieren sesión -->
    <li><a href="buscar.php" class="eq04-nav-enlace">Buscar</a></li>
    <li><a href="filtrar.php" class="eq04-nav-enlace">Filtrar</a></li>
<?php endif; ?>
<?php if ($rol === "cocina" || $rol === "admin"): ?>
    <li><a href="panel.php" class="eq04-nav-enlace">Panel Cocina</a></li>
    <li><a href="productos-listado.php" class="eq04-nav-enlace">Productos</a></li>
<?php endif; ?>
<?php if ($rol === "admin"): ?>
    <li><a href="reporte.php" class="eq04-nav-enlace">Reporte</a></li>
    <li><a href="auditoria.php" class="eq04-nav-enlace">Auditoría</a></li>
<?php endif; ?>
<?php if ($rol !== "visitante"): ?>
    <li><a href="perfil.php" class="eq04-nav-enlace">Perfil</a></li>
<?php endif; ?>
<?php if ($rol !== "visitante"): ?>
    <li>
      <!-- Cerrar sesión por POST con token CSRF -->
      <form action="logout.php" method="post" style="display:inline">
        <?php echo csrf_campo(); ?>
        <button type="submit" class="eq04-nav-enlace">Cerrar Sesión</button>
      </form>
    </li>
<?php endif; ?>
  </ul>
</nav>