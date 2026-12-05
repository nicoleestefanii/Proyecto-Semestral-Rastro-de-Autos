<?php
/** Base de los modelos: comparte la conexión (DRY). */
abstract class Modelo
{
    protected Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::obtener();
    }
}
