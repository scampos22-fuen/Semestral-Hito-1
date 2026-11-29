<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';

// Hito #3: el filtro consulta MySQL, por eso exige sesión
$yo = requerir_rol(ROLES_TODOS);
$esPersonal = in_array($yo['rol'], ROLES_PERSONAL, true);
$idCliente = $esPersonal ? null : $yo['id'];

// Listas blancas: los únicos valores permitidos (los mismos de la clase
// Pedido y de los CHECK de la tabla pedidos)
$modalidadesValidas = Pedido::MODALIDADES;
$estadosValidos = Pedido::ESTADOS;

$errores = [];
$modalidad = "";
$estado = "";

if (isset($_GET["modalidad"]) && is_string($_GET["modalidad"]) && $_GET["modalidad"] !== "") {
    if (in_array($_GET["modalidad"], $modalidadesValidas, true)) {
        $modalidad = $_GET["modalidad"];
    } else {
        $errores[] = "La modalidad seleccionada no es válida.";
    }
}

if (isset($_GET["estado"]) && is_string($_GET["estado"]) && $_GET["estado"] !== "") {
    if (in_array($_GET["estado"], $estadosValidos, true)) {
        $estado = $_GET["estado"];
    } else {
        $errores[] = "El estado seleccionado no es válido.";
    }
}

// Criterio vacío = no filtrar por ese campo (se combinan con AND en el WHERE)
$filtros = ["modalidad" => $modalidad, "estado" => $estado];
$pag = calcular_paginacion(PedidoBD::contar($filtros, $idCliente), pagina_solicitada(), 5);
$pedidos = PedidoBD::buscar($filtros, $idCliente, $pag["limite"], $pag["offset"]);
$caption = "Pedidos filtrados (" . $pag["total"] . ")";

$titulo = "CafeTrack - Filtrar Pedidos";
$descripcion = "Filtro combinado de pedidos por modalidad y estado en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Filtrar Pedidos</h2>
      <?php mostrar_mensajes(); ?>
<?php mostrar_errores($errores); ?>

      <form action="filtrar.php" method="get" class="eq04-formulario">
        <fieldset class="eq04-fieldset">
          <legend class="eq04-legend">Filtro combinado</legend>
          <div class="eq04-filtros">
            <div class="eq04-grupo-campo">
              <label for="modalidad" class="eq04-label">Modalidad:</label>
              <select id="modalidad" name="modalidad" class="eq04-select">
                <option value="">-- Todas --</option>
<?php foreach ($modalidadesValidas as $op): ?>
                <option value="<?php echo sanear($op); ?>"<?php echo $op === $modalidad ? " selected" : ""; ?>><?php echo sanear($op); ?></option>
<?php endforeach; ?>
              </select>
            </div>

            <div class="eq04-grupo-campo">
              <label for="estado" class="eq04-label">Estado:</label>
              <select id="estado" name="estado" class="eq04-select">
                <option value="">-- Todos --</option>
<?php foreach ($estadosValidos as $op): ?>
                <option value="<?php echo sanear($op); ?>"<?php echo $op === $estado ? " selected" : ""; ?>><?php echo sanear($op); ?></option>
<?php endforeach; ?>
              </select>
            </div>
          </div>
        </fieldset>
        <button type="submit" class="eq04-boton-primario">Aplicar filtros</button>
        <a href="filtrar.php">Limpiar</a>
      </form>

<?php require __DIR__ . "/includes/tabla_pedidos.php"; ?>
<?php mostrar_paginacion("filtrar.php", ["modalidad" => $modalidad, "estado" => $estado], $pag); ?>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
