<?php
/**
 * Configuración central. Para cambiar valores en tu equipo crea
 * config/config.local.php devolviendo solo las claves a sobrescribir.
 */
$base = dirname(__DIR__);

// Ruta URL de la aplicación: se detecta sola a partir del script en ejecución, de modo que
// funcione con cualquier nombre de carpeta dentro de www. Se puede forzar en config.local.php.
$script  = PHP_SAPI === 'cli' ? '' : str_replace(chr(92), '/',(string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$urlBase = $script !== '' ? rtrim(dirname($script), '/') : '/' . basename($base);

$config = [
    'app' => [
        'nombre'   => 'Rastro de Autos',
        'url_base' => $urlBase,        // autodetectado (carpeta dentro de www de WAMP)
        'itbms'    => 0.07,             // 7 %
        'debug'    => false,
    ],
    'db' => [
        'host'    => 'localhost',
        'nombre'  => 'rastro_db',
        'usuario' => 'root',
        'clave'   => '',
        'charset' => 'utf8mb4',
    ],
    'rutas' => [
        'base'       => $base,
        'llaves'     => $base . '/storage/keys',
        'facturas'   => $base . '/storage/facturas',
        'logs'       => $base . '/storage/logs',
        'uploads'    => $base . '/uploads/partes',
        'miniaturas' => $base . '/uploads/miniaturas',
    ],
    // Certificado X.509 del sistema para firmar las facturas PDF (TCPDF).
    // Se genera con: php bin/generar_certificado.php
    'certificado' => [
        'crt'   => $base . '/storage/cert/sistema.crt',
        'llave' => $base . '/storage/cert/sistema.key',
        'clave' => 'cambiar-esta-clave',     // sobrescribir en config.local.php
    ],
    // Secreto para el respaldo HMAC (solo si la extensión OpenSSL no existe).
    'hmac_secreto' => 'cambiar-este-secreto-en-config.local.php',
    'subida' => [
        'max_bytes'   => 2 * 1024 * 1024,
        'mimes'       => ['image/jpeg' => 'jpg', 'image/png' => 'png'],
        'miniatura_px' => 220,
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;
