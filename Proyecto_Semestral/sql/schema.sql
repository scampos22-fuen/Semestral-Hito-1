-- =====================================================================
-- CafeTrack - Hito #3 - Estructura de la base de datos (schema.sql)
-- Motor: MySQL 8 / MariaDB 10.4+ (XAMPP)   Juego de caracteres: utf8mb4
--
-- Orden de instalación:
--   1. schema.sql          (este archivo: crea la base y las tablas)
--   2. usuario.sql         (usuario dedicado con privilegios mínimos)
--   3. seed.sql            (datos de prueba y registros dictados en clase)
--   4. procedimientos.sql  (procedimientos almacenados)
--
-- Modelo en 3FN con 7 tablas:
--   roles (catálogo de roles)        usuarios (con su rol)
--   categorias (catálogo)            productos (segunda entidad)
--   pedidos (entidad principal)      pedido_detalle (intermedia N:M)
--   auditoria (registro de acciones)
--
-- Personalización asignada (Hito #1):
--   * Campo especial : pedidos.modalidad  ('Local' | 'Para llevar')
--   * Regla de negocio: hora de retiro entre 07:00 y 16:00
--                       y máximo 5 unidades por pedido.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cafetrack_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE cafetrack_db;

-- Se eliminan en orden inverso a sus dependencias para poder
-- re-ejecutar el script sin errores de llaves foráneas.
DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS pedido_detalle;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

-- ---------------------------------------------------------------------
-- 1. roles: catálogo de los 3 roles del sistema (matriz de permisos).
--    Se separa de usuarios para no repetir el nombre del rol en cada
--    fila (3FN) y poder agregar roles sin tocar la tabla usuarios.
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id_rol       TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(20)      NOT NULL,
    descripcion  VARCHAR(100)     NOT NULL,
    PRIMARY KEY (id_rol),
    CONSTRAINT uq_roles_nombre UNIQUE (nombre),
    CONSTRAINT ck_roles_nombre CHECK (nombre IN ('usuario', 'cocina', 'admin'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. usuarios: cuentas de acceso. La contraseña se guarda solo como
--    hash de password_hash() (VARCHAR(255) por recomendación de PHP).
--    FK id_rol:
--      ON DELETE RESTRICT -> no se puede borrar un rol que tenga usuarios.
--      ON UPDATE CASCADE  -> si cambia el id del rol, se propaga.
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario   INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_rol       TINYINT UNSIGNED NOT NULL,
    nombre       VARCHAR(100)     NOT NULL,
    cedula       VARCHAR(12)      NOT NULL,
    correo       VARCHAR(100)     NOT NULL,
    clave_hash   VARCHAR(255)     NOT NULL,
    activo       TINYINT(1)       NOT NULL DEFAULT 1,
    creado_en    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario),
    CONSTRAINT uq_usuarios_correo UNIQUE (correo),
    CONSTRAINT uq_usuarios_cedula UNIQUE (cedula),
    CONSTRAINT ck_usuarios_nombre CHECK (CHAR_LENGTH(nombre) BETWEEN 3 AND 100),
    CONSTRAINT ck_usuarios_cedula CHECK (cedula REGEXP '^[0-9]{1,2}-[0-9]{3,4}-[0-9]{4}$'),
    CONSTRAINT ck_usuarios_activo CHECK (activo IN (0, 1)),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol)
        REFERENCES roles (id_rol)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. categorias: catálogo de categorías de productos
--    (Ejecutivo, Sopa del Día, Bebida, ...).
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(40)       NOT NULL,
    descripcion  VARCHAR(150)      NULL,
    PRIMARY KEY (id_categoria),
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
    CONSTRAINT ck_categorias_nombre CHECK (CHAR_LENGTH(nombre) >= 3)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. productos: SEGUNDA ENTIDAD (platos y bebidas del menú).
--    FK id_categoria:
--      ON DELETE RESTRICT -> no se borra una categoría con productos;
--                            PHP debe mostrar un mensaje claro.
--      ON UPDATE CASCADE  -> si cambia el id de la categoría, se propaga.
-- ---------------------------------------------------------------------
CREATE TABLE productos (
    id_producto     INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    id_categoria    SMALLINT UNSIGNED NOT NULL,
    nombre          VARCHAR(100)      NOT NULL,
    precio          DECIMAL(5,2)      NOT NULL,
    stock           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    info_alergenos  VARCHAR(150)      NOT NULL DEFAULT 'Ninguno',
    activo          TINYINT(1)        NOT NULL DEFAULT 1,
    creado_en       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_producto),
    CONSTRAINT uq_productos_nombre UNIQUE (nombre),
    CONSTRAINT ck_productos_nombre CHECK (CHAR_LENGTH(nombre) BETWEEN 3 AND 100),
    CONSTRAINT ck_productos_precio CHECK (precio BETWEEN 0.50 AND 20.00),
    CONSTRAINT ck_productos_stock  CHECK (stock <= 200),
    CONSTRAINT ck_productos_activo CHECK (activo IN (0, 1)),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias (id_categoria)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. pedidos: ENTIDAD PRINCIPAL (heredada de la clase Pedido del Hito #2).
--    * codigo      : formato PED-3101 (registros dictados en clase) o
--                    ORD-123 (Hito #2); mismo patrón que Pedido::setId().
--    * modalidad   : CAMPO ESPECIAL asignado ('Local' | 'Para llevar').
--      - 'Para llevar' exige telefono_contacto (8 dígitos, inicia en 6).
--      - 'Local' exige el número de mesa (1 a 30).
--      (ck_pedidos_modalidad_datos impide mezclar ambos datos).
--    * hora_retiro : REGLA DE NEGOCIO, solo entre 07:00 y 16:00.
--    * estado      : Pendiente, En preparación, Listo, Entregado, Cancelado
--                    (estados dictados en clase, semana 14).
--    * alergias    : cambio de requerimiento del Hito #1 (máx. 200).
--    La cédula del cliente NO se repite aquí: se obtiene con JOIN a
--    usuarios (evita una dependencia transitiva, 3FN).
--    FK id_usuario:
--      ON DELETE RESTRICT -> no se borra un cliente con pedidos
--                            (se conserva el historial; se desactiva).
--      ON UPDATE CASCADE  -> si cambia el id del usuario, se propaga.
-- ---------------------------------------------------------------------
CREATE TABLE pedidos (
    id_pedido       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(10)   NOT NULL,
    id_usuario      INT UNSIGNED  NOT NULL,
    fecha           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modalidad          VARCHAR(20)      NOT NULL,
    telefono_contacto  VARCHAR(8)       NULL,
    mesa               TINYINT UNSIGNED NULL,
    hora_retiro     TIME          NOT NULL,
    estado          VARCHAR(20)   NOT NULL DEFAULT 'Pendiente',
    alergias        VARCHAR(200)  NULL,
    actualizado_en  DATETIME      NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pedido),
    CONSTRAINT uq_pedidos_codigo UNIQUE (codigo),
    CONSTRAINT ck_pedidos_codigo CHECK (codigo REGEXP '^(PED|ORD)-[0-9]{3,6}$'),
    CONSTRAINT ck_pedidos_modalidad CHECK (modalidad IN ('Local', 'Para llevar')),
    CONSTRAINT ck_pedidos_telefono CHECK (telefono_contacto REGEXP '^6[0-9]{7}$'),
    CONSTRAINT ck_pedidos_mesa CHECK (mesa BETWEEN 1 AND 30),
    CONSTRAINT ck_pedidos_modalidad_datos CHECK (
        (modalidad = 'Para llevar' AND telefono_contacto IS NOT NULL AND mesa IS NULL)
        OR (modalidad = 'Local' AND mesa IS NOT NULL AND telefono_contacto IS NULL)
    ),
    CONSTRAINT ck_pedidos_hora_retiro CHECK (hora_retiro BETWEEN '07:00:00' AND '16:00:00'),
    CONSTRAINT ck_pedidos_estado CHECK (estado IN
        ('Pendiente', 'En preparación', 'Listo', 'Entregado', 'Cancelado')),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Índices para el buscador, el filtro y la paginación del Hito #2.
CREATE INDEX ix_pedidos_fecha  ON pedidos (fecha);
CREATE INDEX ix_pedidos_filtro ON pedidos (modalidad, estado);

-- ---------------------------------------------------------------------
-- 6. pedido_detalle: TABLA INTERMEDIA de la relación N:M
--    pedidos <-> productos (un pedido tiene varios productos y un
--    producto aparece en muchos pedidos).
--    * cantidad        : 1 a 5 por línea (regla de negocio). El tope de
--                        5 unidades POR PEDIDO se valida en PHP y en el
--                        procedimiento con transacción (un CHECK no
--                        puede sumar filas).
--    * precio_unitario : precio al momento de la venta; no depende del
--                        precio actual del producto, por eso no rompe 3FN.
--    FK id_pedido:
--      ON DELETE CASCADE  -> al borrar un pedido se borran sus líneas.
--      ON UPDATE CASCADE
--    FK id_producto:
--      ON DELETE RESTRICT -> no se borra un producto ya vendido;
--                            PHP muestra "tiene pedidos relacionados".
--      ON UPDATE CASCADE
-- ---------------------------------------------------------------------
CREATE TABLE pedido_detalle (
    id_detalle       INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_pedido        INT UNSIGNED     NOT NULL,
    id_producto      INT UNSIGNED     NOT NULL,
    cantidad         TINYINT UNSIGNED NOT NULL,
    precio_unitario  DECIMAL(5,2)     NOT NULL,
    PRIMARY KEY (id_detalle),
    CONSTRAINT uq_detalle_pedido_producto UNIQUE (id_pedido, id_producto),
    CONSTRAINT ck_detalle_cantidad CHECK (cantidad BETWEEN 1 AND 5),
    CONSTRAINT ck_detalle_precio   CHECK (precio_unitario > 0),
    CONSTRAINT fk_detalle_pedido FOREIGN KEY (id_pedido)
        REFERENCES pedidos (id_pedido)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. auditoria: quién hizo qué y cuándo (insertar, actualizar,
--    eliminar, inicio y cierre de sesión, intentos fallidos).
--    * id_usuario es NULL en un inicio de sesión fallido con un correo
--      que no existe.
--    * id_registro es el id de la fila afectada en tabla_afectada.
--    FK id_usuario:
--      ON DELETE RESTRICT -> un usuario con acciones registradas no se
--                            borra (se desactiva) para no perder la traza.
--      ON UPDATE CASCADE
-- ---------------------------------------------------------------------
CREATE TABLE auditoria (
    id_auditoria    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario      INT UNSIGNED    NULL,
    accion          VARCHAR(20)     NOT NULL,
    tabla_afectada  VARCHAR(30)     NOT NULL,
    id_registro     INT UNSIGNED    NULL,
    detalle         VARCHAR(255)    NULL,
    ip              VARCHAR(45)     NULL,
    fecha_hora      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_auditoria),
    CONSTRAINT ck_auditoria_accion CHECK (accion IN
        ('INSERTAR', 'ACTUALIZAR', 'ELIMINAR', 'INICIO_SESION', 'CIERRE_SESION', 'LOGIN_FALLIDO')),
    CONSTRAINT ck_auditoria_tabla CHECK (tabla_afectada IN
        ('usuarios', 'roles', 'categorias', 'productos', 'pedidos', 'pedido_detalle')),
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE INDEX ix_auditoria_fecha ON auditoria (fecha_hora);

-- =====================================================================
-- CAMBIO DE REQUERIMIENTO (semana 15, dictado en clase):
--   "Los pedidos tienen prioridad (normal o urgente) y la cola de cocina
--    se ordena primero por urgentes y luego por hora de retiro."
--
-- Se agrega con ALTER TABLE (como se haría en una base ya en uso).
-- Para aplicarlo a una base existente SIN borrar datos, usar
-- sql/cambio_requerimiento.sql.
-- =====================================================================
ALTER TABLE pedidos
    ADD COLUMN prioridad VARCHAR(10) NOT NULL DEFAULT 'normal' AFTER estado,
    ADD CONSTRAINT ck_pedidos_prioridad CHECK (prioridad IN ('normal', 'urgente'));

-- Índice para la consulta de la cola de cocina (prioridad + hora de retiro)
CREATE INDEX ix_pedidos_cola ON pedidos (prioridad, hora_retiro);
