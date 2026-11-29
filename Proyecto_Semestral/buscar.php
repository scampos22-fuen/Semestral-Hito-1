<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/clases/PedidoBD.php';

// Hito #3: el buscador consulta MySQL, por eso exige sesión
// (un cliente solo encuentra sus propios pedidos).
$yo = requerir_rol(ROLES_TODOS);
$esPersonal = in_array($yo['rol'], ROLES_PERSONAL, true);
$idCliente = $esPersonal ? null : $yo['id'];

// Leer y limpiar el texto (puede no venir, o venir como arreglo si manipulan la URL)
$texto = (isset($_GET["texto"]) && is_string($_GET["texto"])) ? trim($_GET["texto"]) : "";
$texto = mb_substr($texto, 0, 50);

// El texto viaja como parámetro preparado (LIKE :like_...): un ' OR '1'='1
// se busca literalmente y no altera la consulta.
$filtros = ["texto" => $texto];
$pag = calcular_paginacion(PedidoBD::contar($filtros, $idCliente), pagina_solicitada(), 5);
$pedidos = PedidoBD::buscar($filtros, $idCliente, $pag["limite"], $pag["offset"]);
$caption = "Resultados de la búsqueda";

$titulo = "CafeTrack - Buscar Pedidos";
$descripcion = "Búsqueda de pedidos por plato, cliente o número en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>Buscar Pedidos</h2>
      <?php mostrar_mensajes(); ?>

      <form action="buscar.php" method="get" class="eq04-formulario">
        <fieldset class="eq04-fieldset">
          <legend class="eq04-legend">Búsqueda por plato, cliente o número de pedido</legend>
          <div class="eq04-grupo-campo">
            <label for="texto" class="eq04-label">Texto a buscar:</label>
            <input type="search" id="texto" name="texto" class="eq04-input"
                   maxlength="50" placeholder="Ej: pollo, PED-3101"
                   value="<?php echo sanear($texto); ?>">
          </div>
        </fieldset>
        <button type="submit" class="eq04-boton-primario">Buscar</button>
      </form>

<?php if ($texto !== ""): ?>
      <p>Resultados para: <strong><?php echo sanear($texto); ?></strong>
         (<?php echo $pag["total"]; ?> encontrados)</p>
<?php endif; ?>

<?php require __DIR__ . "/includes/tabla_pedidos.php"; ?>
<?php mostrar_paginacion("buscar.php", ["texto" => $texto], $pag); ?>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
