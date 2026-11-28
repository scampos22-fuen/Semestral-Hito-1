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
