<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/Conexion.php';
require_once __DIR__ . '/Usuario.php';

/*
 * UsuarioBD: acceso a la tabla usuarios para registro e inicio de sesión.
 * Todas las consultas usan sentencias preparadas: el correo que escribe el
 * usuario viaja como parámetro (:correo) y nunca se concatena al SQL, por
 * eso un intento como  ' OR '1'='1  se busca como un correo literal.
 */
class UsuarioBD
{
    private const ERROR_DUPLICADO = 1062;

    // Busca un usuario activo por correo junto con el nombre de su rol.
    public static function buscarPorCorreo(string $correo): ?array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT u.id_usuario, u.nombre, u.correo, u.cedula, u.clave_hash, r.nombre AS rol
               FROM usuarios u
               JOIN roles r ON r.id_rol = u.id_rol
              WHERE u.correo = :correo AND u.activo = 1'
        );
        $stmt->execute([':correo' => $correo]);
        $fila = $stmt->fetch();
        return $fila === false ? null : $fila;
    }

    public static function obtener(int $id): ?array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT u.id_usuario, u.nombre, u.correo, u.cedula, u.creado_en, r.nombre AS rol, r.descripcion AS rol_descripcion
               FROM usuarios u
               JOIN roles r ON r.id_rol = u.id_rol
              WHERE u.id_usuario = :id'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila === false ? null : $fila;
    }

    // Registra un usuario. La contraseña ya llega como hash de password_hash().
    public static function insertar(Usuario $u, string $cedula): int
    {
        $pdo = Conexion::obtener();
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (id_rol, nombre, cedula, correo, clave_hash)
             VALUES ((SELECT id_rol FROM roles WHERE nombre = :rol), :nombre, :cedula, :correo, :hash)'
        );
        try {
            $stmt->execute([
                ':rol'    => $u->getRol(),
                ':nombre' => $u->getNombre(),
                ':cedula' => $cedula,
                ':correo' => $u->getCorreo(),
                ':hash'   => $u->getHash(),
            ]);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === self::ERROR_DUPLICADO) {
                // No se indica si fue el correo o la cédula (evita enumerar cuentas)
                throw new RuntimeException('No fue posible completar el registro con esos datos.');
            }
            error_log('CafeTrack - UsuarioBD::insertar: ' . $e->getMessage());
            throw new RuntimeException('No fue posible completar el registro. Intente de nuevo.');
        }
        return (int) $pdo->lastInsertId();
    }
}
