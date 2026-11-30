<?php
defined('ACCESO') or die('Acceso denegado');

/*
 * Manejo centralizado de errores (Hito #3, Prioridad 4).
 *
 * Objetivo: que el usuario NUNCA vea un Warning, un Notice, un Fatal error
 * ni un mensaje de SQL (que revelan rutas, tablas o consultas). El detalle
 * técnico se guarda con error_log() y en pantalla solo aparece un mensaje
 * genérico con el diseño del sitio.
 */

if (!defined('CAFETRACK_ERRORES')) {
    define('CAFETRACK_ERRORES', true);

    // Nada de errores en pantalla; todos van al log del servidor
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    // Se guarda la salida en un búfer: si algo falla a mitad de la página,
    // se descarta lo ya impreso y se muestra solo la página de error.
    ob_start();

    // Cualquier excepción que nadie atrapó (por ejemplo un PDOException)
    set_exception_handler(function (Throwable $e): void {
        error_log('CafeTrack - excepción no controlada: ' . $e);
        pagina_error(500, 'Ocurrió un problema',
            'No pudimos completar la solicitud. Intente de nuevo en unos minutos.');
    });

    // Errores fatales (memoria, tiempo, etc.) que no pasan por el manejador
    register_shutdown_function(function (): void {
        $e = error_get_last();
        if ($e !== null && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            error_log('CafeTrack - error fatal: ' . $e['message'] . ' en ' . $e['file'] . ':' . $e['line']);
            pagina_error(500, 'Ocurrió un problema',
                'No pudimos completar la solicitud. Intente de nuevo en unos minutos.');
        }
    });
}

// Página de error independiente (no usa la BD ni la sesión, así funciona
// incluso cuando MySQL está caído). Los textos son fijos: no se imprime
// ningún dato del usuario ni de la excepción.
function pagina_error(int $codigo, string $titulo, string $mensaje): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($codigo);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $t = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    $m = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CafeTrack - {$t}</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header class="eq04-header"><h1 class="eq04-titulo-sitio">CafeTrack UTP</h1></header>
  <main class="eq04-contenedor">
    <section class="eq04-seccion">
      <h2>{$t}</h2>
      <p class="eq04-errores" role="alert">{$m}</p>
      <p><a href="index.php">Volver al inicio</a></p>
    </section>
  </main>
  <footer class="eq04-footer"><p>&copy; 2026 CafeTrack - Universidad Tecnológica de Panamá.</p></footer>
</body>
</html>
HTML;
    exit;
}
