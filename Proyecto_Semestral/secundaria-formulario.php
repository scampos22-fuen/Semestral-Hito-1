<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/clases/ProductoBD.php';
require_once __DIR__ . '/clases/Categoria.php';
require_once __DIR__ . '/includes/seguridad.php';

// Solo el administrador crea o edita productos
requerir_rol(ROLES_ADMIN);

// Modo edición si llega ?id=N (entero); si no, es un registro nuevo
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$producto = $id ? ProductoBD::obtener($id) : null;
if ($id && !$producto) {
    $_SESSION["errores"] = ["El producto solicitado no existe."];
    header("Location: productos-listado.php");
    exit;
}

// Valores del formulario: lo que el usuario escribió (si hubo errores),
// luego lo que hay en la base de datos (edición) y por último vacío.
$old = $_SESSION["old_producto"] ?? [];
unset($_SESSION["old_producto"]);
$valor = fn(string $campo, string $columna, string $defecto = "") =>
    (string) ($old[$campo] ?? $producto[$columna] ?? $defecto);

$categorias = Categoria::listar();

$titulo = $producto ? "CafeTrack - Editar Producto" : "CafeTrack - Registrar Producto";
$descripcion = "Formulario para registrar o editar un plato o producto en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2><?php echo $producto ? "Editar Producto" : "Registro de Nuevo Producto / Plato"; ?></h2>
      <?php mostrar_mensajes(); ?>

      <form action="procesar-secundaria.php" method="post" class="eq04-formulario">
        <?= csrf_campo() ?>
<?php if ($producto): ?>
        <input type="hidden" name="id_producto" value="<?php echo (int) $producto["id_producto"]; ?>">
<?php endif; ?>
        <fieldset class="eq04-fieldset">
          <legend class="eq04-legend">Datos del Producto (Segunda Entidad)</legend>

          <div class="eq04-grupo-campo">
            <label for="nombre_producto" class="eq04-label">Nombre del Plato:</label>
            <input type="text" id="nombre_producto" name="nombre_producto" class="eq04-input"
                   required minlength="3" maxlength="100" placeholder="Sancocho con Arroz"
                   value="<?php echo sanear($valor("nombre_producto", "nombre")); ?>">
          </div>

          <div class="eq04-grupo-campo">
            <label for="categoria" class="eq04-label">Categoría:</label>
            <select id="categoria" name="categoria" class="eq04-select" required>
              <option value="">-- Seleccione categoría --</option>
<?php $catActual = $valor("categoria", "id_categoria"); ?>
<?php foreach ($categorias as $c): ?>
              <option value="<?php echo (int) $c["id_categoria"]; ?>"<?php echo (string) $c["id_categoria"] === $catActual ? " selected" : ""; ?>><?php echo sanear($c["nombre"]); ?></option>
<?php endforeach; ?>
            </select>
          </div>

          <div class="eq04-grupo-campo">
            <label for="precio" class="eq04-label">Precio ($):</label>
            <input type="number" id="precio" name="precio" class="eq04-input"
                   required min="0.50" max="20.00" step="0.05" placeholder="2.50"
                   value="<?php echo sanear($valor("precio", "precio")); ?>">
          </div>

          <div class="eq04-grupo-campo">
            <label for="stock_inicial" class="eq04-label">Stock:</label>
            <input type="number" id="stock_inicial" name="stock_inicial" class="eq04-input"
                   required min="0" max="200" value="<?php echo sanear($valor("stock_inicial", "stock", "20")); ?>">
          </div>

          <div class="eq04-grupo-campo">
            <label for="info_alergenos" class="eq04-label">Información de Alérgenos:</label>
            <input type="text" id="info_alergenos" name="info_alergenos" class="eq04-input"
                   required maxlength="150" placeholder="Ej: Contiene mariscos, gluten, lácteos..."
                   value="<?php echo sanear($valor("info_alergenos", "info_alergenos")); ?>">
          </div>
        </fieldset>

        <button type="submit" class="eq04-boton-primario"><?php echo $producto ? "Guardar Cambios" : "Guardar Producto"; ?></button>
        <a href="productos-listado.php">Volver al listado</a>
      </form>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
