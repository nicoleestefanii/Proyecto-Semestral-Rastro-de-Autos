<?php
/**
 * Genera el certificado X.509 autofirmado del sistema para firmar las
 * facturas PDF con TCPDF. Uso: php bin/generar_certificado.php [clave_llave]
 * La misma clave debe ir en config/config.local.php -> certificado.clave
 */
require __DIR__ . '/_arranque.php';

$clave = $argv[1] ?? (string) Config::obtener('certificado.clave');
$dn = [
    'countryName'            => 'PA',
    'stateOrProvinceName'    => 'Panamá',
    'localityName'           => 'Panamá',
    'organizationName'       => 'APAELECTRIC S.A.',
    'organizationalUnitName' => 'Rastro de Autos',
    'commonName'             => 'Rastro de Autos - Facturación',
    'emailAddress'           => 'facturacion@rastro.local',
];
$llave = openssl_pkey_new(EntornoOpenssl::opciones(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]));
$csr   = $llave ? openssl_csr_new($dn, $llave, EntornoOpenssl::opciones(['digest_alg' => 'sha256'])) : false;
$cert  = $csr ? openssl_csr_sign($csr, null, $llave, 3650, EntornoOpenssl::opciones(['digest_alg' => 'sha256'])) : false;
if (!$llave || !$csr || !$cert) {
    fwrite(STDERR, "No se pudo generar el certificado.\n");
    while (($m = openssl_error_string()) !== false) {
        fwrite(STDERR, "  OpenSSL: $m\n");
    }
    fwrite(STDERR, "Revisa 'openssl_conf' en config/config.local.php (ruta de openssl.cnf de PHP).\n");
    exit(1);
}
openssl_x509_export($cert, $crtPem);
openssl_pkey_export($llave, $keyPem, $clave, EntornoOpenssl::opciones());

$destino = dirname((string) Config::obtener('certificado.crt'));
if (!is_dir($destino)) {
    mkdir($destino, 0700, true);
}
file_put_contents(Config::obtener('certificado.crt'), $crtPem);
file_put_contents(Config::obtener('certificado.llave'), $keyPem);
@chmod(Config::obtener('certificado.llave'), 0600);
echo "Certificado creado en $destino\n";
