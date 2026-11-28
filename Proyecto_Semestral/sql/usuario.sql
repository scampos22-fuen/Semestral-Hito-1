-- =====================================================================
-- CafeTrack - Hito #3 - Usuario MySQL dedicado (usuario.sql)
--
-- El sistema NUNCA se conecta con root. Este script crea el usuario
-- 'cafetrack_app' con los privilegios mínimos que necesita la aplicación:
--   SELECT, INSERT, UPDATE, DELETE -> CRUD de las tablas
--   EXECUTE                        -> invocar procedimientos con CALL
-- únicamente sobre la base cafetrack_db. No recibe CREATE, DROP, ALTER,
-- GRANT ni ningún privilegio global.
--
-- IMPORTANTE: la contraseña de este archivo es FICTICIA. Antes de
-- ejecutarlo, cámbiela por una real y escriba esa misma clave solo en
-- config/config.php (que está en .gitignore).
--
-- Se ejecuta como root (o un administrador) desde phpMyAdmin o con:
--   mysql -u root -p < sql/usuario.sql
-- =====================================================================

-- Se crea para 'localhost' (socket / pipe) y '127.0.0.1' (TCP), que es
-- el host que usa config.example.php.
DROP USER IF EXISTS 'cafetrack_app'@'localhost';
DROP USER IF EXISTS 'cafetrack_app'@'127.0.0.1';

CREATE USER 'cafetrack_app'@'localhost' IDENTIFIED BY 'CLAVE_FICTICIA_CAMBIAR';
CREATE USER 'cafetrack_app'@'127.0.0.1' IDENTIFIED BY 'CLAVE_FICTICIA_CAMBIAR';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
    ON cafetrack_db.* TO 'cafetrack_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
    ON cafetrack_db.* TO 'cafetrack_app'@'127.0.0.1';

FLUSH PRIVILEGES;

-- Verificación (debe listar solo los 5 privilegios sobre cafetrack_db):
SHOW GRANTS FOR 'cafetrack_app'@'localhost';
SHOW GRANTS FOR 'cafetrack_app'@'127.0.0.1';
