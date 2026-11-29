<?php
define('ACCESO' , true);
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/clases/PedidoBD.php';
require_once __DIR__ . '/clases/ProductoBD.php';
require_once __DIR__ . '/includes/seguridad.php';

// Cualquier usuario con sesión puede crear; solo cocina y admin editan
$yo = requerir_rol(ROLES_TODOS);
$esPersonal = in_array($yo['rol'], ROLES_PERSONAL, true);

// Modo edición si llega ?id=N (entero); si no, es un pedido nuevo
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id && !$esPersonal) {
    acceso_denegado();
}
$pedido = $id ? PedidoBD::obtener($id) : null;
if ($id && !$pedido) {
    $_SESSION["errores"] = ["El pedido solicitado no existe."];
    header("Location: principal-listado.php");
    exit;
}

// Valores: lo que escribió el usuario (si hubo errores) o lo guardado en la BD
$old = $_SESSION["old"] ?? [];
unset($_SESSION["old"]);
$modalidadBD = $pedido ? ($pedido["modalidad"] === "Local" ? "comer_en_local" : "para_llevar") : null;
$valores = [
    "cedula_estudiante"      => $old["cedula_estudiante"] ?? "",
    "producto_id"            => $old["producto_id"] ?? "",
    "cantidad"               => $old["cantidad"] ?? "1",
    "modalidad_consumo"      => $old["modalidad_consumo"] ?? $modalidadBD ?? "para_llevar",
    "telefono_contacto"      => $old["telefono_contacto"] ?? $pedido["telefono_contacto"] ?? "",
    "mesa"                   => $old["mesa"] ?? $pedido["mesa"] ?? "",
    "hora_retiro"            => $old["hora_retiro"] ?? (isset($pedido["hora_retiro"]) ? substr($pedido["hora_retiro"], 0, 5) : ""),
    "estado"                 => $old["estado"] ?? $pedido["estado"] ?? "Pendiente",
    "prioridad"              => $old["prioridad"] ?? $pedido["prioridad"] ?? "normal",
    "alergias_restricciones" => $old["alergias_restricciones"] ?? $pedido["alergias"] ?? "",
];
$v = fn(string $campo) => sanear((string) $valores[$campo]);

$productos = $pedido ? [] : ProductoBD::listar();

$titulo = $pedido ? "CafeTrack - Editar Pedido" : "CafeTrack - Realizar Pedido";
$descripcion = "Formulario para realizar o editar un pedido en CafeTrack.";
require_once __DIR__ . "/includes/encabezado.php";
?>

  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2><?php echo $pedido ? "Editar Pedido " . sanear($pedido["codigo"]) : "Formulario de Solicitud de Pedido"; ?></h2>
      <?php mostrar_mensajes(); ?>

      <form action="procesar_principal.php" method="post" class="eq04-formulario">
        <?= csrf_campo() ?>
<?php if ($pedido): ?>
        <input type="hidden" name="id_pedido" value="<?php echo (int) $pedido["id_pedido"]; ?>">
<?php endif; ?>
        <fieldset class="eq04-fieldset">
          <legend class="eq04-legend">Datos del Pedido y Cliente</legend>

<?php if ($pedido): ?>
          <!-- En edición el cliente y los productos no cambian -->
          <p><strong>Cliente:</strong> <?php echo sanear($pedido["cliente"]); ?> (<?php echo sanear($pedido["cedula"]); ?>)</p>
          <p><strong>Productos:</strong>
<?php foreach ($pedido["lineas"] as $l): ?>
            <?php echo sanear($l["nombre"]); ?> ×<?php echo (int) $l["cantidad"]; ?>;
<?php endforeach; ?>
          </p>
<?php else: ?>
<?php if (!$esPersonal): ?>
          <!-- El cliente solo puede pedir a su nombre: la cédula se toma de su sesión -->
          <p><strong>Cliente:</strong> <?php echo sanear($yo['nombre']); ?></p>
<?php else: ?>
          <div class="eq04-grupo-campo">
            <label for="cedula_estudiante" class="eq04-label">Cédula o ID Estudiantil:</label>
            <input type="text" id="cedula_estudiante" name="cedula_estudiante" class="eq04-input"
                   required pattern="[0-9]{1,2}-[0-9]{3,4}-[0-9]{4}" placeholder="8-999-9999" autocomplete="off"
                   value="<?php echo $v("cedula_estudiante"); ?>">
          </div>
<?php endif; ?>

          <div class="eq04-grupo-campo">
            <label for="producto_id" class="eq04-label">Plato Seleccionado:</label>
            <select id="producto_id" name="producto_id" class="eq04-select" required>
              <option value="">-- Seleccione un plato --</option>
<?php foreach ($productos as $pr): ?>
              <option value="<?php echo (int) $pr["id_producto"]; ?>"<?php echo (string) $pr["id_producto"] === (string) $valores["producto_id"] ? " selected" : ""; ?>>
                <?php echo sanear($pr["nombre"]); ?> ($<?php echo number_format((float) $pr["precio"], 2); ?>)
              </option>
<?php endforeach; ?>
            </select>
          </div>

          <div class="eq04-grupo-campo">
            <label for="cantidad" class="eq04-label">Cantidad (Máximo 5):</label>
            <input type="number" id="cantidad" name="cantidad" class="eq04-input"
                   required min="1" max="5" value="<?php echo $v("cantidad"); ?>">
          </div>
<?php endif; ?>

          <!-- CAMPO ESPECIAL ASIGNADO -->
          <div class="eq04-grupo-campo">
            <label for="modalidad_consumo" class="eq04-label">Modalidad de Consumo (Campo Especial):</label>
            <select id="modalidad_consumo" name="modalidad_consumo" class="eq04-select" required>
              <option value="para_llevar"<?php echo $valores["modalidad_consumo"] === "para_llevar" ? " selected" : ""; ?>>Para llevar (Empaque compostable)</option>
              <option value="comer_en_local"<?php echo $valores["modalidad_consumo"] === "comer_en_local" ? " selected" : ""; ?>>Comer en el local</option>
            </select>
          </div>

          <div class="eq04-grupo-campo">
            <label for="telefono_contacto" class="eq04-label">Teléfono (solo Para llevar):</label>
            <input type="tel" id="telefono_contacto" name="telefono_contacto" class="eq04-input"
                   pattern="6[0-9]{7}" maxlength="8" placeholder="61234567"
                   value="<?php echo $v("telefono_contacto"); ?>">
          </div>

          <div class="eq04-grupo-campo">
            <label for="mesa" class="eq04-label">Mesa (solo Comer en el local):</label>
            <input type="number" id="mesa" name="mesa" class="eq04-input"
                   min="1" max="30" placeholder="7" value="<?php echo $v("mesa"); ?>">
          </div>

          <!-- REGLA DE NEGOCIO EN CAMPO DE HORA -->
          <div class="eq04-grupo-campo">
            <label for="hora_retiro" class="eq04-label">Hora Programada de Retiro (07:00 a 16:00):</label>
            <input type="time" id="hora_retiro" name="hora_retiro" class="eq04-input"
                   required min="07:00" max="16:00" value="<?php echo $v("hora_retiro"); ?>">
          </div>

<?php if ($pedido): ?>
          <div class="eq04-grupo-campo">
            <label for="estado" class="eq04-label">Estado:</label>
            <select id="estado" name="estado" class="eq04-select" required>
<?php foreach (Pedido::ESTADOS as $e): ?>
              <option value="<?php echo sanear($e); ?>"<?php echo $e === $valores["estado"] ? " selected" : ""; ?>><?php echo sanear($e); ?></option>
<?php endforeach; ?>
            </select>
          </div>
<?php endif; ?>

<?php if ($esPersonal): ?>
          <!-- CAMBIO DE REQUERIMIENTO (SEMANA 15): solo cocina y admin fijan la prioridad -->
          <div class="eq04-grupo-campo">
            <label for="prioridad" class="eq04-label">Prioridad:</label>
            <select id="prioridad" name="prioridad" class="eq04-select" required>
<?php foreach (Pedido::PRIORIDADES as $pr): ?>
              <option value="<?php echo sanear($pr); ?>"<?php echo $pr === $valores["prioridad"] ? " selected" : ""; ?>><?php echo sanear(ucfirst($pr)); ?></option>
<?php endforeach; ?>
            </select>
          </div>
<?php endif; ?>

          <!-- CAMBIO DE REQUERIMIENTO (SEMANA 5) -->
          <div class="eq04-grupo-campo">
            <label for="alergias_restricciones" class="eq04-label">Alergias o Restricciones Alimentarias:</label>
            <textarea id="alergias_restricciones" name="alergias_restricciones" class="eq04-textarea"
                      maxlength="200" placeholder="Ejemplo: Intolerancia a la lactosa, alergia al maní..."><?php echo $v("alergias_restricciones"); ?></textarea>
          </div>
        </fieldset>

        <button type="submit" class="eq04-boton-primario"><?php echo $pedido ? "Guardar Cambios" : "Confirmar y Guardar Pedido"; ?></button>
        <a href="principal-listado.php">Volver al listado</a>
      </form>
    </section>
  </main>

<?php require_once __DIR__ . "/includes/pie.php"; ?>
