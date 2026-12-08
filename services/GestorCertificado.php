<?php
/**
 * Certificado X.509 autofirmado del sistema, usado para firmar las facturas PDF (TCPDF).
 * Si falta, o si su llave no se abre con certificado.clave, se genera de nuevo de forma
 * automática: la factura no depende de un paso manual de instalación. Las facturas ya
 * emitidas conservan su propio certificado embebido y siguen siendo verificables.
 */
final class GestorCertificado
{
    /** ¿Existen el certificado y la llave, y la llave se abre con la clave configurada? */
    public static function utilizable(): bool
    {
        $crt   = (string) Config::obtener('certificado.crt');
        $llave = (string) Config::obtener('certificado.llave');
        if (!is_file($crt) || !is_file($llave)) {
            return false;
        }
        $pem = file_get_contents($llave);
        return $pem !== false
            && @openssl_pkey_get_private($pem, (string) Config::obtener('certificado.clave')) !== false;
    }

    /** Genera el certificado solo si hace falta. */
    public static function asegurar(): void
    {
        if (!self::utilizable()) {
            self::generar();
        }
    }

    /** @throws RuntimeException si OpenSSL no puede generarlo o no se puede escribir en storage/cert */
    public static function generar(?string $clave = null): void
    {
        $clave ??= (string) Config::obtener('certificado.clave');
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
            $detalle = '';
            while (($m = openssl_error_string()) !== false) {
                $detalle .= ' ' . $m;
            }
            throw new RuntimeException('No se pudo generar el certificado.' . $detalle
                . " Revisa 'openssl_conf' en config/config.local.php (ruta de openssl.cnf de PHP).");
        }
        openssl_x509_export($cert, $crtPem);
        openssl_pkey_export($llave, $keyPem, $clave, EntornoOpenssl::opciones());

        $destino = dirname((string) Config::obtener('certificado.crt'));
        if (!is_dir($destino) && !mkdir($destino, 0700, true)) {
            throw new RuntimeException('No existe la carpeta del certificado.');
        }
        if (file_put_contents((string) Config::obtener('certificado.crt'), $crtPem, LOCK_EX) === false
            || file_put_contents((string) Config::obtener('certificado.llave'), $keyPem, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo guardar el certificado.');
        }
        @chmod((string) Config::obtener('certificado.llave'), 0600);
    }
}
