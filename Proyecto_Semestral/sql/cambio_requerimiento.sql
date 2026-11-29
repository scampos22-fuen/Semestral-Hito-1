-- =====================================================================
-- CafeTrack - Cambio de requerimiento de la semana 15
--   "Los pedidos tienen prioridad (normal o urgente) y la cola de cocina
--    se ordena primero por urgentes y luego por hora de retiro."
--
-- Aplica el cambio a una base cafetrack_db YA INSTALADA, sin borrar datos
-- (en una instalación nueva no hace falta: schema.sql y seed.sql ya lo
-- incluyen). Se ejecuta como root:
--   mysql -u root -p --default-character-set=utf8mb4 cafetrack_db < sql/cambio_requerimiento.sql
--   mysql -u root -p --default-character-set=utf8mb4 cafetrack_db < sql/procedimientos.sql
-- =====================================================================
USE cafetrack_db;

-- 1. Estructura: nueva columna con valor por defecto y CHECK
ALTER TABLE pedidos
    ADD COLUMN prioridad VARCHAR(10) NOT NULL DEFAULT 'normal' AFTER estado,
    ADD CONSTRAINT ck_pedidos_prioridad CHECK (prioridad IN ('normal', 'urgente'));

CREATE INDEX ix_pedidos_cola ON pedidos (prioridad, hora_retiro);

-- 2. Datos semilla: PED-3103 pasa a urgente
UPDATE pedidos SET prioridad = 'urgente' WHERE codigo = 'PED-3103';

-- 3. Consulta de la cola de cocina (la misma que usa PedidoBD::colaCocina()):
--    primero los urgentes y, dentro de cada grupo, por hora de retiro.
SELECT codigo, prioridad, TIME_FORMAT(hora_retiro, '%H:%i') AS retiro, estado
  FROM pedidos
 WHERE estado IN ('Pendiente', 'En preparación', 'Listo')
 ORDER BY CASE WHEN prioridad = 'urgente' THEN 0 ELSE 1 END, hora_retiro;
