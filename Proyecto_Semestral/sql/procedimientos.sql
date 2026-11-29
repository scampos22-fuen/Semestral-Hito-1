-- =====================================================================
-- CafeTrack - Hito #3 - Procedimientos almacenados (procedimientos.sql)
--
-- Se ejecuta DESPUÉS de schema.sql y seed.sql, como root:
--   mysql -u root -p --default-character-set=utf8mb4 cafetrack_db < sql/procedimientos.sql
--
-- El usuario de la aplicación (cafetrack_app) los invoca con CALL gracias
-- al privilegio EXECUTE (sql/usuario.sql). Desde PHP se llaman con
-- sentencias preparadas: CALL sp_x(:param1, :param2, ...).
--
--   1. sp_registrar_pedido : inserta pedido + detalle y descuenta stock
--                            dentro de una TRANSACCIÓN (COMMIT / ROLLBACK).
--   2. sp_resumen_ventas   : reporte de ventas por producto en un rango
--                            de fechas (usa la tabla intermedia N:M).
-- =====================================================================

USE cafetrack_db;

DROP PROCEDURE IF EXISTS sp_registrar_pedido;
DROP PROCEDURE IF EXISTS sp_resumen_ventas;

DELIMITER //

-- ---------------------------------------------------------------------
-- 1. sp_registrar_pedido
--    Guarda un pedido de un solo producto en tres pasos que deben
--    ocurrir juntos (o no ocurrir):
--      a) INSERT en pedidos
--      b) INSERT en pedido_detalle con el precio actual del producto
--      c) UPDATE productos: descuenta el stock
--    Si algo falla (stock insuficiente, CHECK violado, código repetido...)
--    el HANDLER hace ROLLBACK y RESIGNAL devuelve el error a PHP.
--    Devuelve una fila con el id del pedido creado.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_pedido(
    IN p_codigo      VARCHAR(10),
    IN p_id_usuario  INT UNSIGNED,
    IN p_id_producto INT UNSIGNED,
    IN p_cantidad    TINYINT UNSIGNED,
    IN p_modalidad   VARCHAR(20),
    IN p_telefono    VARCHAR(8),
    IN p_mesa        TINYINT UNSIGNED,
    IN p_hora        TIME,
    IN p_alergias    VARCHAR(200),
    IN p_prioridad   VARCHAR(10)     -- cambio de requerimiento semana 15
)
BEGIN
    DECLARE v_precio    DECIMAL(5,2);
    DECLARE v_stock     SMALLINT UNSIGNED;
    DECLARE v_id_pedido INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;   -- PHP recibe el error original (se registra en error_log)
    END;

    -- Regla de negocio: máximo 5 unidades por pedido
    IF p_cantidad IS NULL OR p_cantidad < 1 OR p_cantidad > 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad debe estar entre 1 y 5.';
    END IF;

    START TRANSACTION;

        -- FOR UPDATE bloquea la fila del producto hasta el COMMIT, para que
        -- dos pedidos simultáneos no vendan el mismo stock.
        SELECT precio, stock INTO v_precio, v_stock
          FROM productos
         WHERE id_producto = p_id_producto AND activo = 1
         FOR UPDATE;

        IF v_precio IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto seleccionado no está disponible.';
        END IF;

        IF v_stock < p_cantidad THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No hay suficiente stock del producto seleccionado.';
        END IF;

        INSERT INTO pedidos (codigo, id_usuario, modalidad, telefono_contacto, mesa,
                             hora_retiro, estado, prioridad, alergias)
        VALUES (p_codigo, p_id_usuario, p_modalidad, p_telefono, p_mesa,
                p_hora, 'Pendiente', COALESCE(p_prioridad, 'normal'), NULLIF(p_alergias, ''));

        SET v_id_pedido = LAST_INSERT_ID();

        INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio_unitario)
        VALUES (v_id_pedido, p_id_producto, p_cantidad, v_precio);

        UPDATE productos
           SET stock = stock - p_cantidad
         WHERE id_producto = p_id_producto;

    COMMIT;

    SELECT v_id_pedido AS id_pedido;
END //

-- ---------------------------------------------------------------------
-- 2. sp_resumen_ventas
--    Reporte por producto entre dos fechas (incluidas): cuántos pedidos,
--    cuántas unidades y cuánto dinero. No cuenta pedidos cancelados.
--    JOIN pedidos + pedido_detalle (N:M) + productos + categorias.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_resumen_ventas(
    IN p_desde DATE,
    IN p_hasta DATE
)
BEGIN
    SELECT pr.nombre                                  AS producto,
           c.nombre                                   AS categoria,
           COUNT(DISTINCT p.id_pedido)                AS pedidos,
           SUM(d.cantidad)                            AS unidades,
           SUM(d.cantidad * d.precio_unitario)        AS total
      FROM pedidos p
      JOIN pedido_detalle d ON d.id_pedido    = p.id_pedido
      JOIN productos pr     ON pr.id_producto = d.id_producto
      JOIN categorias c     ON c.id_categoria = pr.id_categoria
     WHERE p.estado <> 'Cancelado'
       AND DATE(p.fecha) BETWEEN p_desde AND p_hasta
     GROUP BY pr.id_producto, pr.nombre, c.nombre
     ORDER BY total DESC, producto;
END //

DELIMITER ;
