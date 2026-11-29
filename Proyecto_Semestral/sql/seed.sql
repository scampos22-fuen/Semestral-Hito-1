-- =====================================================================
-- CafeTrack - Hito #3 - Datos de prueba (seed.sql)
--
-- Se ejecuta DESPUÉS de schema.sql sobre la base recién creada:
--   mysql -u root -p --default-character-set=utf8mb4 cafetrack_db < sql/seed.sql
--
-- Incluye los 5 registros dictados en clase (semana 14): PED-3101 a
-- PED-3105, copiados tal cual (apóstrofes, ñ, & y etiquetas HTML).
-- El cliente "<u>Café</u> Express S.A." se guarda SIN escapar: el escape
-- con htmlspecialchars() se hace al mostrarlo (prueba de XSS almacenado).
--
-- Usuarios de prueba (contraseñas solo para pruebas locales, NO son
-- credenciales de la base de datos):
--   admin@cafetrack.test   / Admin2026!    (rol admin)
--   cocina@cafetrack.test  / Cocina2026!   (rol cocina)
--   clientes de los pedidos / Cliente2026! (rol usuario)
-- =====================================================================

SET NAMES utf8mb4;
USE cafetrack_db;

-- ---------------------------------------------------------------------
-- Catálogo de roles (deben existir antes que los usuarios)
-- ---------------------------------------------------------------------
INSERT INTO roles (id_rol, nombre, descripcion) VALUES
    (1, 'usuario', 'Cliente (estudiante o administrativo)'),
    (2, 'cocina',  'Cocina / personal de despacho'),
    (3, 'admin',   'Administrador de la cafetería');

-- ---------------------------------------------------------------------
-- Usuarios: 1 admin, 1 cocina y los 5 clientes dictados en clase
-- (cédula y correo de los clientes son ficticios)
-- ---------------------------------------------------------------------
INSERT INTO usuarios (id_usuario, id_rol, nombre, cedula, correo, clave_hash) VALUES
    (1, 3, 'Administrador CafeTrack', '8-100-1000', 'admin@cafetrack.test',
        '$2y$12$bodw5MnOI6Ww4YdTZQUzHutWp7btY6GeAJiPdUzoACOCzSRAwHgGa'),
    (2, 2, 'Personal de Cocina',      '8-200-2000', 'cocina@cafetrack.test',
        '$2y$12$k9JjHUFvzrbmtVlTcxJclus/hGml7WoFAk37vlYsd7k0CZlz6GneK'),
    (3, 1, 'Diego Quintero-Araúz',    '8-931-3101', 'diego.quintero@cafetrack.test',
        '$2y$12$tXd5fceKb1fApYCRq/RNTeymB3EYYOvX/ds6Afve99vDUA2f7zliG'),
    (4, 1, 'María José O''Neill',      '8-932-3102', 'mariajose.oneill@cafetrack.test',
        '$2y$12$tXd5fceKb1fApYCRq/RNTeymB3EYYOvX/ds6Afve99vDUA2f7zliG'),
    (5, 1, 'Raúl Zambrano-Ñúñez',     '8-933-3103', 'raul.zambrano@cafetrack.test',
        '$2y$12$tXd5fceKb1fApYCRq/RNTeymB3EYYOvX/ds6Afve99vDUA2f7zliG'),
    (6, 1, '<u>Café</u> Express S.A.', '8-934-3104', 'cafe.express@cafetrack.test',
        '$2y$12$tXd5fceKb1fApYCRq/RNTeymB3EYYOvX/ds6Afve99vDUA2f7zliG'),
    (7, 1, 'Lucía Montenegro',         '8-935-3105', 'lucia.montenegro@cafetrack.test',
        '$2y$12$tXd5fceKb1fApYCRq/RNTeymB3EYYOvX/ds6Afve99vDUA2f7zliG');

-- ---------------------------------------------------------------------
-- Catálogo de categorías
-- ---------------------------------------------------------------------
INSERT INTO categorias (id_categoria, nombre, descripcion) VALUES
    (1, 'Ejecutivo',    'Plato fuerte con arroz y acompañantes'),
    (2, 'Sopa del Día', 'Sopas y sancochos'),
    (3, 'Bebida',       'Jugos, sodas y bebidas calientes'),
    (4, 'Ensalada',     'Ensaladas frías'),
    (5, 'Sándwich',     'Sándwiches y emparedados');

-- ---------------------------------------------------------------------
-- Productos (segunda entidad)
-- ---------------------------------------------------------------------
INSERT INTO productos (id_producto, id_categoria, nombre, precio, stock, info_alergenos) VALUES
    (1, 1, 'Ejecutivo de pollo',   3.50, 40, 'Ninguno'),
    (2, 1, 'Arroz con pollo',      2.75, 40, 'Ninguno'),
    (3, 2, 'Sopa del día',         2.25, 30, 'Apio'),
    (4, 2, 'Sancocho',             2.25, 25, 'Ninguno'),
    (5, 4, 'Ensalada César',       3.25, 20, 'Lácteos, gluten, huevo'),
    (6, 3, 'Jugo & hielo',         1.00, 60, 'Ninguno'),
    (7, 5, 'Sándwich vegetariano', 3.00, 15, 'Gluten'),
    (8, 3, 'Café con leche',       0.75, 80, 'Lácteos');

-- ---------------------------------------------------------------------
-- Pedidos: los 5 registros dictados en clase (semana 14)
--   "Para llevar (tel. ...)" -> modalidad 'Para llevar' + telefono_contacto
--   "En local (mesa N)"      -> modalidad 'Local' + mesa
-- ---------------------------------------------------------------------
INSERT INTO pedidos (id_pedido, codigo, id_usuario, fecha, modalidad, telefono_contacto, mesa, hora_retiro, estado, alergias) VALUES
    (1, 'PED-3101', 3, '2026-11-16 09:10:00', 'Para llevar', '61234567', NULL, '12:15', 'En preparación', NULL),
    (2, 'PED-3102', 4, '2026-11-16 09:25:00', 'Local',       NULL,       7,    '11:45', 'Pendiente',      NULL),
    (3, 'PED-3103', 5, '2026-11-16 09:40:00', 'Para llevar', '69876543', NULL, '13:30', 'Listo',          NULL),
    (4, 'PED-3104', 6, '2026-11-16 10:05:00', 'Local',       NULL,       12,   '12:00', 'Entregado',      NULL),
    (5, 'PED-3105', 7, '2026-11-16 10:30:00', 'Local',       NULL,       3,    '14:10', 'Cancelado',      NULL);

-- ---------------------------------------------------------------------
-- Detalle de cada pedido (tabla intermedia N:M pedidos <-> productos)
-- precio_unitario = precio del producto al momento de la venta
-- ---------------------------------------------------------------------
INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio_unitario) VALUES
    (1, 1, 2, 3.50),   -- PED-3101: Ejecutivo de pollo x2
    (2, 5, 1, 3.25),   -- PED-3102: Ensalada César x1
    (2, 6, 1, 1.00),   --           y Jugo & hielo x1
    (3, 2, 1, 2.75),   -- PED-3103: Arroz con pollo x1
    (4, 3, 3, 2.25),   -- PED-3104: Sopa del día x3
    (5, 7, 1, 3.00);   -- PED-3105: Sándwich vegetariano x1

-- ---------------------------------------------------------------------
-- CAMBIO DE REQUERIMIENTO (semana 15): prioridad de los pedidos.
-- La columna prioridad nace con DEFAULT 'normal'; se marca como urgente
-- PED-3103 (retiro 13:30) para la prueba obligatoria: debe aparecer en la
-- cola de cocina ANTES que PED-3102 (normal, retiro 11:45).
-- ---------------------------------------------------------------------
UPDATE pedidos SET prioridad = 'urgente' WHERE codigo = 'PED-3103';
