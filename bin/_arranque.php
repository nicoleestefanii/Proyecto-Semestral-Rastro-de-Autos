<?php
/** Arranque común de los scripts de consola. */
if (PHP_SAPI !== 'cli') {
    exit('Solo desde la línea de comandos.');
}
$base = dirname(__DIR__);
require $base . '/core/Config.php';
Config::cargar(require $base . '/config/config.php');
require $base . '/core/Autoloader.php';
Autoloader::registrar($base);
require $base . '/core/helpers.php';
EntornoOpenssl::aplicar();
