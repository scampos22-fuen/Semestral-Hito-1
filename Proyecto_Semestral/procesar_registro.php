<?php
define('ACCESO', true);
session_start();
require_once __DIR__ . "/includes/funciones.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/clases/Validador.php";
require_once __DIR__ . "/clases/UsuarioBD.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirigir("registro.php");
}
if (!csrf_valido($_POST["csrf"] ?? null)) {
    $_SESSION["errores"] = ["Solicitud no válida. Recarga la página e intenta de nuevo."];
    redirigir("registro.php");
}

$nombre = Validador::texto($_POST, "nombre_completo");
$cedula = Validador::texto($_POST, "cedula_registro");
$correo = Validador::texto($_POST, "correo_registro");
$clave  = is_string($_POST["clave_registro"] ?? null) ? $_POST["clave_registro"] : "";

$v = new Validador();
$v->requerido("Nombre", $nombre)->longitud("Nombre", $nombre, 3, 80);
$v->requerido("Correo", $correo)->correo("Correo", $correo);
$v->cedula("Cédula", $cedula);
$v->requerido("Contraseña", $clave)->longitud("Contraseña", $clave, 8, 50);

$errores = $v->errores();
if (!$errores) {
    try {
        $hash    = password_hash($clave, PASSWORD_DEFAULT);
        // El registro público SIEMPRE crea clientes: los roles cocina y admin
        // no se pueden elegir desde el formulario (evita escalar privilegios).
        $usuario = new Usuario($nombre, $correo, $hash, "usuario");
        UsuarioBD::insertar($usuario, $cedula);
    } catch (InvalidArgumentException | RuntimeException $e) {
        $errores[] = $e->getMessage();
    }
}

if ($errores) {
    $_SESSION["errores"] = $errores;
    $_SESSION["old"] = [
        "nombre_completo" => $nombre,
        "cedula_registro" => $cedula,
        "correo_registro" => $correo,
    ];
    redirigir("registro.php");
}

$_SESSION["mensaje"] = "Registro exitoso. Ya puedes iniciar sesión.";
redirigir("login.php");