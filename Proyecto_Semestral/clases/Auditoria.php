<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/Conexion.php';

/*
 * Auditoria: registra quién hizo qué y cuándo en la tabla auditoria
 * (usuario, acción, tabla, id del registro, detalle, IP y fecha/hora).
 *
 * - La fecha/hora la pone MySQL (DEFAULT CURRENT_TIMESTAMP).
 * - El usuario sale de la SESIÓN, no de datos que envíe el navegador.
 * - Si el registro falla, se anota en error_log() y la operación del
 *   usuario continúa (la auditoría nunca muestra errores técnicos).
 * - Nunca se guardan contraseñas en el detalle.
 */
class Auditoria
{
    public const INSERTAR      = 'INSERTAR';
    public const ACTUALIZAR    = 'ACTUALIZAR';
    public const ELIMINAR      = 'ELIMINAR';
    public const INICIO_SESION = 'INICIO_SESION';
    public const CIERRE_SESION = 'CIERRE_SESION';
    public const LOGIN_FALLIDO = 'LOGIN_FALLIDO';

    public static function registrar(
        string $accion,
        string $tabla,
        ?int $idRegistro = null,
        string $detalle = '',
        ?int $idUsuario = null
    ): void {
        // Por defecto, el usuario que tiene la sesión iniciada
        $idUsuario = $idUsuario ?? (isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null);

        try {
            $stmt = Conexion::obtener()->prepare(
                'INSERT INTO auditoria (id_usuario, accion, tabla_afectada, id_registro, detalle, ip)
                 VALUES (:usuario, :accion, :tabla, :registro, :detalle, :ip)'
            );
            $stmt->execute([
                ':usuario'  => $idUsuario,
                ':accion'   => $accion,
                ':tabla'    => $tabla,
                ':registro' => $idRegistro,
                ':detalle'  => $detalle !== '' ? mb_substr($detalle, 0, 255) : null,
                ':ip'       => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
            ]);
        } catch (PDOException $e) {
            error_log('CafeTrack - Auditoria::registrar: ' . $e->getMessage());
        }
    }

    // Últimos registros con el nombre del usuario (JOIN), para el administrador
    public static function ultimos(int $limite = 50): array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT a.fecha_hora, a.accion, a.tabla_afectada, a.id_registro, a.detalle, a.ip,
                    COALESCE(u.nombre, \'(desconocido)\') AS usuario
               FROM auditoria a
               LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
              ORDER BY a.id_auditoria DESC
              LIMIT :limite'
        );
        // LIMIT recibe un ENTERO como parámetro (PDO::PARAM_INT)
        $stmt->bindValue(':limite', max(1, min($limite, 200)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
