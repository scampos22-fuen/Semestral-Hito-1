<?php
defined('ACCESO') or die('Acceso denegado');
require_once __DIR__ . '/Conexion.php';

/*
 * Categoria: lectura del catálogo de categorías (tabla categorias).
 * Se usa para llenar el <select> del formulario de productos y para
 * validar con lista blanca que la categoría elegida exista.
 */
class Categoria
{
    public static function listar(): array
    {
        $stmt = Conexion::obtener()->prepare(
            'SELECT id_categoria, nombre FROM categorias ORDER BY nombre'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Devuelve solo los ids, para Validador::listaBlanca()
    public static function ids(): array
    {
        return array_column(self::listar(), 'id_categoria');
    }
}
