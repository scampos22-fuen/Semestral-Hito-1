<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/../includes/errores.php';

/*
 * Conexion: centraliza el acceso a MySQL con PDO.
 *
 * - Lee las credenciales de config/config.php (no se sube a GitHub).
 * - Usa una sola conexión por petición (patrón visto en clase: atributo estático).
 * - Si algo falla, el detalle técnico va a error_log() y el usuario
 *   solo ve un mensaje genérico (nunca $e->getMessage()).
 */
class Conexion
{
    private static ?PDO $pdo = null;

    public static function obtener(): PDO
    {
        if (self::$pdo === null) {
            $ruta = __DIR__ . '/../config/config.php';

            if (!is_file($ruta)) {
                error_log('CafeTrack: falta config/config.php (copiar config.example.php).');
                self::falla();
            }

            $cfg = require $ruta;

            try {
                self::$pdo = new PDO(
                    'mysql:host=' . $cfg['host'] . ';dbname=' . $cfg['bd'] . ';charset=utf8mb4',
                    $cfg['usuario'],
                    $cfg['clave'],
                    [
                        // Los errores de SQL lanzan PDOException (se atrapan con try/catch)
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        // Cada fila llega como arreglo asociativo: $fila['codigo']
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        // Sentencias preparadas reales en el servidor MySQL
                        // (además permite pasar LIMIT/OFFSET como enteros)
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                error_log('CafeTrack - error de conexión: ' . $e->getMessage());
                self::falla();
            }
        }
        return self::$pdo;
    }

    // Mensaje genérico para el usuario: sin datos técnicos (ni host, ni
    // usuario, ni el texto de la PDOException). Página 503 con el diseño
    // del sitio, generada por includes/errores.php.
    private static function falla(): void
    {
        pagina_error(503, 'Servicio no disponible',
            'No fue posible conectar con el sistema. Intente de nuevo más tarde.');
    }
}
