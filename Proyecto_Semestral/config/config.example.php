<?php
/*
 * CafeTrack - Plantilla de configuración de la base de datos (Hito #3)
 *
 * Este archivo SÍ se sube al repositorio y solo contiene valores FICTICIOS.
 *
 * Instalación:
 *   1. Copiar este archivo como config/config.php (ese archivo está en .gitignore
 *      y NUNCA se sube a GitHub).
 *   2. Reemplazar 'clave' por la contraseña real definida al ejecutar sql/usuario.sql.
 *
 * El sistema se conecta con el usuario dedicado 'cafetrack_app', que solo tiene
 * SELECT, INSERT, UPDATE, DELETE y EXECUTE sobre la base cafetrack_db.
 * Prohibido usar el usuario root.
 */
defined('ACCESO') or die('Acceso denegado');

return [
    'host'    => '127.0.0.1',              // Servidor MySQL/MariaDB local
    'bd'      => 'cafetrack_db',           // Base creada por sql/schema.sql
    'usuario' => 'cafetrack_app',          // Usuario con privilegios mínimos (sql/usuario.sql)
    'clave'   => 'CLAVE_FICTICIA_CAMBIAR', // Valor ficticio: poner la clave real solo en config.php
];
