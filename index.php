<?php
/**
 * Controlador frontal. Todas las peticiones llegan aquí: ?r=controlador/accion
 * Solo se ejecutan clases *Controller existentes y métodos públicos accionXxx.
 */
declare(strict_types=1);

date_default_timezone_set('America/Panama');

$base = __DIR__;
require_once $base . '/core/Config.php';
Config::cargar(require $base . '/config/config.php');
require_once $base . '/core/Autoloader.php';
Autoloader::registrar($base);
require $base . '/core/helpers.php';
EntornoOpenssl::aplicar();   // openssl.cnf: config.local.php o autodetección (sin rutas fijas)

ErrorHandler::registrar();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'self'");

Auth::iniciarSesion();

$ruta = (string) ($_GET['r'] ?? 'tienda/index');
if (!preg_match('/^([a-z]+)\/([a-z]+)$/', $ruta, $m)) {
    throw new HttpException('Página no encontrada.', 404);
}
$clase  = ucfirst($m[1]) . 'Controller';
$metodo = 'accion' . ucfirst($m[2]);

if (!class_exists($clase) || !is_subclass_of($clase, Controller::class)
    || !method_exists($clase, $metodo) || !(new ReflectionMethod($clase, $metodo))->isPublic()) {
    throw new HttpException('Página no encontrada.', 404);
}
(new $clase())->$metodo();
