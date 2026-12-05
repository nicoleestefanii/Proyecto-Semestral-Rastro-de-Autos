<?php
/** Carga automática de clases propias por carpeta (MVC). */
final class Autoloader
{
    public static function registrar(string $base): void
    {
        spl_autoload_register(static function (string $clase) use ($base): void {
            foreach (['core', 'contracts', 'services', 'models', 'controllers'] as $dir) {
                $f = "$base/$dir/$clase.php";
                if (is_file($f)) {
                    require_once $f;
                    return;
                }
            }
        });
        $vendor = $base . '/vendor/autoload.php';
        if (is_file($vendor)) {
            require_once $vendor;
        }
    }
}
