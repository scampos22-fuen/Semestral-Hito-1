<?php
define('ACCESO' , true);
session_start();
require_once __DIR__ . "/includes/funciones.php";
require_once __DIR__ . "/includes/csrf.php";
require_once __DIR__ . "/clases/Validador.php";
require_once __DIR__ . "/clases/UsuarioBD.php";
require_once __DIR__ . "/clases/Auditoria.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirigir("login.php");
}

if (!csrf_valido($_POST["csrf"] ?? null)) {
    $_SESSION["errores"] = ["Solicitud no válida. Recarga la página e intenta de nuevo."];
    redirigir("login.php");
}

$correo = Validador::texto($_POST, "correo_login");
$clave  = is_string($_POST["clave_login"] ?? null) ? $_POST["clave_login"] : "";

// Mensaje ÚNICO para cualquier fallo: no revela si falló el correo o la clave
$mensajeFallo = "Correo o contraseña incorrectos.";

$v = new Validador();
$v->requerido("Correo", $correo)->longitud("Correo", $correo, 1, 100);
$v->requerido("Contraseña", $clave)->longitud("Contraseña", $clave, 1, 50);

$usuario = null;
if ($v->esValido()) {
    // Sentencia preparada: el correo es un parámetro, no parte del SQL
    $usuario = UsuarioBD::buscarPorCorreo($correo);
}

// password_verify() compara la clave con el hash guardado por password_hash()
if (!$usuario || !password_verify($clave, $usuario["clave_hash"])) {
    // Se audita el intento fallido (sin guardar la contraseña escrita)
    Auditoria::registrar(Auditoria::LOGIN_FALLIDO, "usuarios", $usuario ? (int) $usuario["id_usuario"] : null,
        "Intento con el correo: " . $correo, $usuario ? (int) $usuario["id_usuario"] : null);
    $_SESSION["errores"]    = [$mensajeFallo];
    $_SESSION["old_correo"] = $correo;
    redirigir("login.php");
}

// Nuevo identificador de sesión al autenticarse (evita fijación de sesión)
session_regenerate_id(true);
$_SESSION["id_usuario"] = (int) $usuario["id_usuario"];
$_SESSION["usuario"]    = $usuario["nombre"];
$_SESSION["rol"]        = $usuario["rol"];
Auditoria::registrar(Auditoria::INICIO_SESION, "usuarios", (int) $usuario["id_usuario"], "Inicio de sesión");

$_SESSION["mensaje"] = "Bienvenido(a), " . $usuario["nombre"] . ".";
redirigir("index.php");
