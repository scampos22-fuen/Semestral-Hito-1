<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/Conexion.php';
require_once __DIR__ . '/Producto.php';

/*
 * ProductoBD: operaciones CRUD de la tabla productos.
 * TODAS las consultas usan sentencias preparadas: los datos del usuario
 * viajan como parámetros (:nombre, :id...) y nunca se concatenan al SQL.
 */
class ProductoBD
{
    // Código de MySQL cuando una llave foránea impide borrar (fila con hijos)
    private const ERROR_FK = 1451;
    // Código de MySQL cuando se repite un valor UNIQUE
    private const ERROR_DUPLICADO = 1062;

    // LISTA BLANCA para ORDER BY: los nombres de columna y la dirección NO se
    // pueden pasar como parámetros preparados, así que solo se aceptan estas
    // claves. Lo que envíe el usuario se usa como CLAVE del arreglo; al SQL
    // solo llega el valor fijo escrito aquí.
    public const ORDENES = [
        'categoria' => 'c.nombre',
        'nombre'    => 'p.nombre',
        'precio'    => 'p.precio',
        'stock'     => 'p.stock',
    ];
    public const DIRECCIONES = ['asc' => 'ASC', 'desc' => 'DESC'];

    // LISTAR (JOIN #1): muestra el nombre de la categoría en lugar de su id
    public static function listar(string $orden = 'categoria', string $dir = 'asc'): array
    {
        $columna   = in_array($orden, array_keys(self::ORDENES), true) ? self::ORDENES[$orden] : 'c.nombre';
        $direccion = in_array($dir, array_keys(self::DIRECCIONES), true) ? self::DIRECCIONES[$dir] : 'ASC';

        $sql = 'SELECT p.id_producto, p.nombre, p.precio, p.stock, p.info_alergenos,
                       c.nombre AS categoria
                  FROM productos p
                  JOIN categorias c ON c.id_categoria = p.id_categoria
                 WHERE p.activo = 1
                 ORDER BY ' . $columna . ' ' . $direccion . ', p.nombre';
        $stmt = Conexion::obtener()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function obtener(int $id): ?array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT id_producto, id_categoria, nombre, precio, stock, info_alergenos
               FROM productos
              WHERE id_producto = :id'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila === false ? null : $fila;
    }

    // INSERTAR: devuelve el id generado por AUTO_INCREMENT
    public static function insertar(Producto $p): int
    {
        $pdo = Conexion::obtener();
        $stmt = $pdo->prepare(
            'INSERT INTO productos (id_categoria, nombre, precio, stock, info_alergenos)
             VALUES (:categoria, :nombre, :precio, :stock, :alergenos)'
        );
        try {
            $stmt->execute(self::parametros($p));
        } catch (PDOException $e) {
            self::traducirError($e);
        }
        return (int) $pdo->lastInsertId();
    }

    // ACTUALIZAR
    public static function actualizar(int $id, Producto $p): void
    {
        $stmt = Conexion::obtener()->prepare(
            'UPDATE productos
                SET id_categoria = :categoria, nombre = :nombre, precio = :precio,
                    stock = :stock, info_alergenos = :alergenos
              WHERE id_producto = :id'
        );
        $datos = self::parametros($p);
        $datos[':id'] = $id;
        try {
            $stmt->execute($datos);
        } catch (PDOException $e) {
            self::traducirError($e);
        }
    }

    // ELIMINAR: si el producto ya está en pedidos, la FK (ON DELETE RESTRICT)
    // lo impide y se muestra un mensaje claro en lugar del error técnico.
    public static function eliminar(int $id): bool
    {
        $stmt = Conexion::obtener()->prepare('DELETE FROM productos WHERE id_producto = :id');
        try {
            $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            self::traducirError($e);
        }
        return $stmt->rowCount() === 1;
    }

    // Cuántas líneas de pedido usan este producto (dependencias en la N:M)
    public static function contarPedidos(int $id): int
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT COUNT(DISTINCT id_pedido) FROM pedido_detalle WHERE id_producto = :id'
        );
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    private static function parametros(Producto $p): array
    {
        return [
            ':categoria' => $p->getIdCategoria(),
            ':nombre'    => $p->getNombre(),
            ':precio'    => $p->getPrecio(),
            ':stock'     => $p->getStock(),
            ':alergenos' => $p->getAlergenos(),
        ];
    }

    // Convierte errores conocidos en mensajes para el usuario.
    // Cualquier otro error se registra en error_log y se muestra genérico.
    private static function traducirError(PDOException $e): void
    {
        $codigo = (int) ($e->errorInfo[1] ?? 0);
        if ($codigo === self::ERROR_FK) {
            throw new RuntimeException('No se puede eliminar: el producto tiene pedidos relacionados.');
        }
        if ($codigo === self::ERROR_DUPLICADO) {
            throw new RuntimeException('Ya existe un producto con ese nombre.');
        }
        error_log('CafeTrack - ProductoBD: ' . $e->getMessage());
        throw new RuntimeException('No fue posible guardar el producto. Intente de nuevo.');
    }
}
