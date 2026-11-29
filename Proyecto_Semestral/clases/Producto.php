<?php
defined('ACCESO') or die('Acceso denegado');

/*
 * Producto: segunda entidad (platos y bebidas del menú).
 * Valida los datos antes de guardarlos; las mismas reglas existen como
 * CHECK en sql/schema.sql (doble capa: PHP + base de datos).
 */
class Producto
{
    private int $idCategoria;
    private string $nombre;
    private float $precio;
    private int $stock;
    private string $alergenos;

    public function __construct(int $idCategoria, string $nombre, float $precio, int $stock, string $alergenos)
    {
        $this->setIdCategoria($idCategoria);
        $this->setNombre($nombre);
        $this->setPrecio($precio);
        $this->setStock($stock);
        $this->setAlergenos($alergenos);
    }

    public function getIdCategoria(): int { return $this->idCategoria; }
    public function getNombre(): string   { return $this->nombre; }
    public function getPrecio(): float    { return $this->precio; }
    public function getStock(): int       { return $this->stock; }
    public function getAlergenos(): string { return $this->alergenos; }

    public function setIdCategoria(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException("Seleccione una categoría válida.");
        }
        $this->idCategoria = $id;
    }

    public function setNombre(string $nombre): void
    {
        $nombre = trim($nombre);
        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
            throw new InvalidArgumentException("El nombre del producto debe tener entre 3 y 100 caracteres.");
        }
        $this->nombre = $nombre;
    }

    public function setPrecio(float $precio): void
    {
        if ($precio < 0.50 || $precio > 20.00) {
            throw new InvalidArgumentException("El precio debe estar entre $0.50 y $20.00.");
        }
        $this->precio = round($precio, 2);
    }

    public function setStock(int $stock): void
    {
        if ($stock < 0 || $stock > 200) {
            throw new InvalidArgumentException("El stock debe estar entre 0 y 200.");
        }
        $this->stock = $stock;
    }

    public function setAlergenos(string $alergenos): void
    {
        $alergenos = trim($alergenos);
        if ($alergenos === "" || mb_strlen($alergenos) > 150) {
            throw new InvalidArgumentException('Indique los alérgenos (o "Ninguno"), máximo 150 caracteres.');
        }
        $this->alergenos = $alergenos;
    }
}
