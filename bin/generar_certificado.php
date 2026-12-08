<?php
/**
 * Genera (o regenera) el certificado X.509 autofirmado del sistema para firmar las
 * facturas PDF con TCPDF. Uso: php bin/generar_certificado.php [clave_llave]
 * La misma clave debe ir en config/config.local.php -> certificado.clave
 * (Opcional: si falta, el sistema lo genera solo al emitir la primera factura.)
 */
require __DIR__ . '/_arranque.php';

try {
    GestorCertificado::generar($argv[1] ?? null);
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
echo 'Certificado creado en ' . dirname((string) Config::obtener('certificado.crt')) . "\n";
