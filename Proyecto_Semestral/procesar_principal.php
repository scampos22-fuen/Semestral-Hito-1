<?php
define('ACCESO' , true);
session_start();
require_once __DIR__ . "/includes/funciones.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/clases/Validador.php";
require_once __DIR__ . "/clases/PedidoBD.php";
require_once __DIR__ . "/clases/ProductoBD.php";
require_once __DIR__ . "/includes/seguridad.php";
require_once __DIR__ . "/clases/UsuarioBD.php";
require_once __DIR__ . "/clases/Auditoria.php";

// Verificación de rol en el servidor en cada petición
$yo = requerir_rol(ROLES_TODOS);
$esPersonal = in_array($yo["rol"], ROLES_PERSONAL, true);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirigir("principal-formulario.php");
}

// Si llega id_pedido es una ACTUALIZACIÓN; si no, una INSERCIÓN
$id = filter_input(INPUT_POST, "id_pedido", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$volver = $id ? "principal-formulario.php?id=" . $id : "principal-formulario.php";

// Editar pedidos es solo para cocina y admin
if ($id && !$esPersonal) {
    acceso_denegado();
}

if (!csrf_valido($_POST["csrf"] ?? null)) {
    $_SESSION["errores"] = ["Solicitud no válida. Recarga la página e intenta de nuevo."];
    redirigir($volver);
}

$actual = $id ? PedidoBD::obtener($id) : null;
if ($id && !$actual) {
    $_SESSION["errores"] = ["El pedido solicitado no existe."];
    redirigir("principal-listado.php");
}

$cedula       = Validador::texto($_POST, "cedula_estudiante");
$producto_id  = Validador::texto($_POST, "producto_id");
$cantidad_txt = Validador::texto($_POST, "cantidad");
$modalidad_id = Validador::texto($_POST, "modalidad_consumo");
$telefono     = Validador::texto($_POST, "telefono_contacto");
$mesa_txt     = Validador::texto($_POST, "mesa");
$hora         = Validador::texto($_POST, "hora_retiro");
$estado       = Validador::texto($_POST, "estado");
$alergias     = Validador::texto($_POST, "alergias_restricciones");
// Cambio de requerimiento (semana 15): solo cocina y admin fijan la prioridad;
// en los pedidos de un cliente se ignora lo que envíe y queda 'normal'.
$prioridad    = $esPersonal ? Validador::texto($_POST, "prioridad") : ($actual["prioridad"] ?? "normal");

// Lista blanca: código del formulario => valor del sistema (campo especial)
$modalidades = ["para_llevar" => "Para llevar", "comer_en_local" => "Local"];

// Primera capa: Validador (reutilizado del Hito #2)
$v = new Validador();
if (!$actual) {
    // Solo al crear: cliente (si lo indica el personal), plato y cantidad
    if ($esPersonal) {
        $v->cedula("Cédula", $cedula);
    }
    $v->listaBlanca("Plato", $producto_id, array_column(ProductoBD::listar(), "id_producto"));
    $v->rango("Cantidad", $cantidad_txt, 1, 5);
} else {
    $v->listaBlanca("Estado", $estado, Pedido::ESTADOS);
}
$v->listaBlanca("Modalidad", $modalidad_id, array_keys($modalidades));
$v->regla(
    "Hora",
    preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1
        && $hora >= "07:00" && $hora <= "16:00",
    "La hora de retiro debe estar entre 07:00 y 16:00."
);
$v->longitud("Alergias", $alergias, 0, 200);
$v->listaBlanca("Prioridad", $prioridad, Pedido::PRIORIDADES);
$errores = $v->errores();

$idCliente = null;
if (!$errores && !$actual && !$esPersonal) {
    // Un cliente siempre pide a su nombre: se ignora cualquier cédula enviada
    $idCliente = $yo["id"];
    $cedula = UsuarioBD::obtener($yo["id"])["cedula"];
} elseif (!$errores && !$actual) {
    $idCliente = PedidoBD::idClientePorCedula($cedula);
    if ($idCliente === null) {
        $errores[] = "No existe un cliente registrado con esa cédula.";
    }
}

if (!$errores) {
    try {
        $modalidad = $modalidades[$modalidad_id];
        // Segunda capa: la clase Pedido valida el resto (formato, contacto según modalidad...)
        if ($actual) {
            $pedido = new Pedido(
                $actual["codigo"],
                $actual["fecha"],
                $actual["lineas"][0]["nombre"] ?? "Sin productos",
                $modalidad,
                $actual["cedula"],
                max(1, min(5, (int) array_sum(array_column($actual["lineas"], "cantidad")))),
                $hora,
                $estado,
                $alergias,
                $modalidad === "Para llevar" ? $telefono : null,
                $modalidad === "Local" ? (int) $mesa_txt : null,
                $prioridad
            );
            PedidoBD::actualizar($id, $pedido);
            Auditoria::registrar(Auditoria::ACTUALIZAR, "pedidos", $id,
                "Pedido " . $pedido->getId() . ": estado " . $pedido->getEstado() . ", prioridad " . $pedido->getPrioridad());
            $_SESSION["mensaje"] = "Pedido " . $pedido->getId() . " actualizado correctamente.";
        } else {
            $pedido = new Pedido(
                PedidoBD::siguienteCodigo(),
                date("Y-m-d H:i"),
                "Producto " . $producto_id,
                $modalidad,
                $cedula,
                (int) $cantidad_txt,
                $hora,
                "Pendiente",
                $alergias,
                $modalidad === "Para llevar" ? $telefono : null,
                $modalidad === "Local" ? (int) $mesa_txt : null,
                $prioridad
            );
            $idNuevo = PedidoBD::insertar($pedido, $idCliente, (int) $producto_id);
            Auditoria::registrar(Auditoria::INSERTAR, "pedidos", $idNuevo, "Pedido " . $pedido->getId());
            $_SESSION["mensaje"] = "Pedido " . $pedido->getId() . " registrado correctamente.";
        }
        redirigir("principal-listado.php");
    } catch (InvalidArgumentException | RuntimeException $e) {
        // Mensajes propios (validación o error traducido): seguros de mostrar
        $errores[] = $e->getMessage();
    }
}

$_SESSION["errores"] = $errores;
$_SESSION["old"] = [
    "cedula_estudiante"      => $cedula,
    "producto_id"            => $producto_id,
    "cantidad"               => $cantidad_txt,
    "modalidad_consumo"      => $modalidad_id,
    "telefono_contacto"      => $telefono,
    "mesa"                   => $mesa_txt,
    "hora_retiro"            => $hora,
    "estado"                 => $estado,
    "prioridad"              => $prioridad,
    "alergias_restricciones" => $alergias,
];
redirigir($volver);
