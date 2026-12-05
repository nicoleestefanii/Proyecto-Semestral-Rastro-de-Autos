<?php
/** Acceso de solo lectura a la configuración (notación punto: "db.host"). */
final class Config
{
    private static ?array $datos = null;

    public static function cargar(array $datos): void
    {
        self::$datos = $datos;
    }

    public static function obtener(string $ruta, mixed $defecto = null): mixed
    {
        $nodo = self::$datos ?? [];
        foreach (explode('.', $ruta) as $clave) {
            if (!is_array($nodo) || !array_key_exists($clave, $nodo)) {
                return $defecto;
            }
            $nodo = $nodo[$clave];
        }
        return $nodo;
    }
}
