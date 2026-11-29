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
                       p.telefono_contacto, p.mesa, p.hora_retiro, p.estado,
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

    // Cola de cocina: pedidos que todavía no se entregan ni se cancelan,
    // ordenados por hora de retiro.
    public static function colaCocina(): array
    {
        $sql = "SELECT p.id_pedido, p.codigo, p.modalidad, p.telefono_contacto, p.mesa,
                       p.hora_retiro, p.estado, p.alergias, u.cedula,
                       GROUP_CONCAT(CONCAT(pr.nombre, ' ×', d.cantidad)
                                    ORDER BY pr.nombre SEPARATOR ', ') AS detalle
                  FROM pedidos p
                  JOIN usuarios u            ON u.id_usuario   = p.id_usuario
                  LEFT JOIN pedido_detalle d ON d.id_pedido    = p.id_pedido
                  LEFT JOIN productos pr     ON pr.id_producto = d.id_producto
                 WHERE p.estado IN ('Pendiente', 'En preparación', 'Listo')
                 GROUP BY p.id_pedido
                 ORDER BY p.hora_retiro, p.codigo";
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

    // INSERTAR: el pedido y su línea de detalle se guardan en una
    // TRANSACCIÓN (o se guardan las dos tablas o ninguna).
    public static function insertar(Pedido $p, int $idUsuario, int $idProducto): int
    {
        $pdo = Conexion::obtener();
        try {
            $pdo->beginTransaction();

            // Precio actual del producto (se guarda como precio histórico)
            $stmt = $pdo->prepare('SELECT precio FROM productos WHERE id_producto = :id AND activo = 1');
            $stmt->execute([':id' => $idProducto]);
            $precio = $stmt->fetchColumn();
            if ($precio === false) {
                throw new InvalidArgumentException('El producto seleccionado no está disponible.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO pedidos (codigo, id_usuario, modalidad, telefono_contacto, mesa,
                                      hora_retiro, estado, alergias)
                 VALUES (:codigo, :usuario, :modalidad, :telefono, :mesa, :hora, :estado, :alergias)'
            );
            $stmt->execute([
                ':codigo'    => $p->getId(),
                ':usuario'   => $idUsuario,
                ':modalidad' => $p->getModalidad(),
                ':telefono'  => $p->getTelefono(),
                ':mesa'      => $p->getMesa(),
                ':hora'      => $p->getHoraRetiro(),
                ':estado'    => $p->getEstado(),
                ':alergias'  => $p->getAlergias() !== '' ? $p->getAlergias() : null,
            ]);
            $idPedido = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio_unitario)
                 VALUES (:pedido, :producto, :cantidad, :precio)'
            );
            $stmt->execute([
                ':pedido'   => $idPedido,
                ':producto' => $idProducto,
                ':cantidad' => $p->getCantidad(),
                ':precio'   => $precio,
            ]);

            $pdo->commit();
            return $idPedido;
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            throw $e;
        } catch (PDOException $e) {
            $pdo->rollBack();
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
                    hora_retiro = :hora, estado = :estado, alergias = :alergias
              WHERE id_pedido = :id'
        );
        try {
            $stmt->execute([
                ':modalidad' => $p->getModalidad(),
                ':telefono'  => $p->getTelefono(),
                ':mesa'      => $p->getMesa(),
                ':hora'      => $p->getHoraRetiro(),
                ':estado'    => $p->getEstado(),
                ':alergias'  => $p->getAlergias() !== '' ? $p->getAlergias() : null,
                ':id'        => $id,
            ]);
        } catch (PDOException $e) {
            error_log('CafeTrack - PedidoBD::actualizar: ' . $e->getMessage());
            throw new RuntimeException('No fue posible actualizar el pedido. Intente de nuevo.');
        }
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
