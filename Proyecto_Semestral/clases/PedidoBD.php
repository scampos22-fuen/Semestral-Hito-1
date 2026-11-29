<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/Conexion.php';
require_once __DIR__ . '/Pedido.php';

/*
 * PedidoBD: operaciones CRUD de la entidad principal (pedidos).
 * TODAS las consultas son sentencias preparadas; ningún dato del usuario
 * se concatena dentro del SQL.
 */
class PedidoBD
{
    // LISTAR (JOIN #2): reporte que usa la tabla intermedia pedido_detalle
    // para mostrar el cliente, los productos de cada pedido y su total.
    // $idUsuario: null = todos los pedidos (cocina/admin); un id = solo los
    // pedidos de ese cliente (rol usuario).
    public static function listar(?int $idUsuario = null): array
    {
        $sql = "SELECT p.id_pedido, p.codigo, p.fecha, p.modalidad,
                       p.telefono_contacto, p.mesa, p.hora_retiro, p.estado, p.prioridad,
                       u.nombre AS cliente,
                       GROUP_CONCAT(CONCAT(pr.nombre, ' ×', d.cantidad)
                                    ORDER BY pr.nombre SEPARATOR ', ') AS detalle,
                       COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS total
                  FROM pedidos p
                  JOIN usuarios u             ON u.id_usuario  = p.id_usuario
                  LEFT JOIN pedido_detalle d  ON d.id_pedido   = p.id_pedido
                  LEFT JOIN productos pr      ON pr.id_producto = d.id_producto
                 WHERE (:todos = 1 OR p.id_usuario = :usuario)
                 GROUP BY p.id_pedido
                 ORDER BY p.fecha DESC, p.codigo DESC";
        $stmt = Conexion::obtener()->prepare($sql);
        $stmt->execute([
            ':todos'   => $idUsuario === null ? 1 : 0,
            ':usuario' => $idUsuario ?? 0,
        ]);
        return $stmt->fetchAll();
    }

    // Cola de cocina: pedidos que todavía no se entregan ni se cancelan.
    // CAMBIO DE REQUERIMIENTO (semana 15): primero los URGENTES y luego,
    // dentro de cada grupo, por hora de retiro. Ej.: un urgente de las 13:30
    // aparece antes que uno normal de las 11:45.
    public static function colaCocina(): array
    {
        $sql = "SELECT p.id_pedido, p.codigo, p.modalidad, p.telefono_contacto, p.mesa,
                       p.hora_retiro, p.estado, p.prioridad, p.alergias, u.cedula,
                       u.nombre AS cliente,
                       GROUP_CONCAT(CONCAT(pr.nombre, ' ×', d.cantidad)
                                    ORDER BY pr.nombre SEPARATOR ', ') AS detalle
                  FROM pedidos p
                  JOIN usuarios u            ON u.id_usuario   = p.id_usuario
                  LEFT JOIN pedido_detalle d ON d.id_pedido    = p.id_pedido
                  LEFT JOIN productos pr     ON pr.id_producto = d.id_producto
                 WHERE p.estado IN ('Pendiente', 'En preparación', 'Listo')
                 GROUP BY p.id_pedido
                 ORDER BY CASE WHEN p.prioridad = 'urgente' THEN 0 ELSE 1 END,
                          p.hora_retiro, p.codigo";
        $stmt = Conexion::obtener()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Un pedido con los datos del cliente; null si no existe
    public static function obtener(int $id): ?array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT p.*, u.nombre AS cliente, u.cedula
               FROM pedidos p
               JOIN usuarios u ON u.id_usuario = p.id_usuario
              WHERE p.id_pedido = :id'
        );
        $stmt->execute([':id' => $id]);
        $pedido = $stmt->fetch();
        if ($pedido === false) {
            return null;
        }
        $pedido['lineas'] = self::lineas($id);
        return $pedido;
    }

    // Productos de un pedido (JOIN pedido_detalle + productos)
    public static function lineas(int $idPedido): array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT pr.id_producto, pr.nombre, d.cantidad, d.precio_unitario,
                    d.cantidad * d.precio_unitario AS subtotal
               FROM pedido_detalle d
               JOIN productos pr ON pr.id_producto = d.id_producto
              WHERE d.id_pedido = :id
              ORDER BY pr.nombre'
        );
        $stmt->execute([':id' => $idPedido]);
        return $stmt->fetchAll();
    }

    // Busca al cliente por su cédula; null si no está registrado
    public static function idClientePorCedula(string $cedula): ?int
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT id_usuario FROM usuarios WHERE cedula = :cedula AND activo = 1'
        );
        $stmt->execute([':cedula' => $cedula]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // Siguiente código PED-NNNN (el número más alto + 1). No recibe datos
    // del usuario; aun así se usa prepare() para mantener la misma regla.
    public static function siguienteCodigo(): string
    {
        $stmt = Conexion::obtener()->prepare(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(codigo, 5) AS UNSIGNED)), 3100) + 1
               FROM pedidos WHERE codigo LIKE 'PED-%'"
        );
        $stmt->execute();
        return 'PED-' . $stmt->fetchColumn();
    }

    // INSERTAR: se delega al procedimiento almacenado sp_registrar_pedido
    // (sql/procedimientos.sql), que guarda pedido + detalle y descuenta el
    // stock dentro de una TRANSACCIÓN con COMMIT / ROLLBACK.
    // Se invoca con CALL y parámetros preparados (nada se concatena).
    public static function insertar(Pedido $p, int $idUsuario, int $idProducto): int
    {
        $stmt = Conexion::obtener()->prepare(
            'CALL sp_registrar_pedido(:codigo, :usuario, :producto, :cantidad,
                                      :modalidad, :telefono, :mesa, :hora, :alergias, :prioridad)'
        );
        try {
            $stmt->execute([
                ':codigo'    => $p->getId(),
                ':usuario'   => $idUsuario,
                ':producto'  => $idProducto,
                ':cantidad'  => $p->getCantidad(),
                ':modalidad' => $p->getModalidad(),
                ':telefono'  => $p->getTelefono(),
                ':mesa'      => $p->getMesa(),
                ':hora'      => $p->getHoraRetiro(),
                ':alergias'  => $p->getAlergias(),
                ':prioridad' => $p->getPrioridad(),
            ]);
            $idPedido = (int) $stmt->fetchColumn();
            $stmt->closeCursor();   // libera el resultado del CALL
            return $idPedido;
        } catch (PDOException $e) {
            // SQLSTATE 45000 = mensaje propio del procedimiento (SIGNAL), seguro de mostrar
            if (($e->errorInfo[0] ?? '') === '45000') {
                throw new InvalidArgumentException((string) $e->errorInfo[2]);
            }
            error_log('CafeTrack - PedidoBD::insertar: ' . $e->getMessage());
            throw new RuntimeException('No fue posible registrar el pedido. Intente de nuevo.');
        }
    }

    // ACTUALIZAR: datos generales del pedido (modalidad, contacto, hora,
    // estado y alergias). Los productos del pedido no se modifican aquí.
    public static function actualizar(int $id, Pedido $p): void
    {
        $stmt = Conexion::obtener()->prepare(
            'UPDATE pedidos
                SET modalidad = :modalidad, telefono_contacto = :telefono, mesa = :mesa,
                    hora_retiro = :hora, estado = :estado, prioridad = :prioridad, alergias = :alergias
              WHERE id_pedido = :id'
        );
        try {
            $stmt->execute([
                ':modalidad' => $p->getModalidad(),
                ':telefono'  => $p->getTelefono(),
                ':mesa'      => $p->getMesa(),
                ':hora'      => $p->getHoraRetiro(),
                ':estado'    => $p->getEstado(),
                ':prioridad' => $p->getPrioridad(),
                ':alergias'  => $p->getAlergias() !== '' ? $p->getAlergias() : null,
                ':id'        => $id,
            ]);
        } catch (PDOException $e) {
            error_log('CafeTrack - PedidoBD::actualizar: ' . $e->getMessage());
            throw new RuntimeException('No fue posible actualizar el pedido. Intente de nuevo.');
        }
    }

    // REPORTE: procedimiento almacenado sp_resumen_ventas con dos fechas
    // ('AAAA-MM-DD') pasadas como parámetros preparados.
    public static function resumenVentas(string $desde, string $hasta): array
    {
        $stmt = Conexion::obtener()->prepare('CALL sp_resumen_ventas(:desde, :hasta)');
        $stmt->execute([':desde' => $desde, ':hasta' => $hasta]);
        $filas = $stmt->fetchAll();
        $stmt->closeCursor();
        return $filas;
    }

    // ELIMINAR: sus líneas en pedido_detalle se borran solas (ON DELETE CASCADE)
    public static function eliminar(int $id): bool
    {
        $stmt = Conexion::obtener()->prepare('DELETE FROM pedidos WHERE id_pedido = :id');
        try {
            $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('CafeTrack - PedidoBD::eliminar: ' . $e->getMessage());
            throw new RuntimeException('No fue posible eliminar el pedido. Intente de nuevo.');
        }
        return $stmt->rowCount() === 1;
    }
}
