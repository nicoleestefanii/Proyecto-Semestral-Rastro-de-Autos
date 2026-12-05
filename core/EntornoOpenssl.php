<?php
/**
 * Localiza el openssl.cnf de PHP sin rutas fijas en el código.
 *
 * Orden de búsqueda:
 *   1. «openssl_conf» en config/config.local.php (ruta explícita).
 *   2. Variable de entorno OPENSSL_CONF, si el sistema ya la define.
 *   3. Autodetección junto a la instalación de PHP (extras/ssl/openssl.cnf en
 *      WampServer, etc.), a partir de extension_dir y del php.ini cargado.
 * Si no se encuentra nada, no se toca el entorno y OpenSSL usa su valor por defecto.
 */
final class EntornoOpenssl
{
    private static ?string $ruta = null;
    private static bool $resuelta = false;

    /** Ruta del openssl.cnf a usar, o null si no se encontró ninguna. */
    public static function ruta(): ?string
    {
        if (self::$resuelta) {
            return self::$ruta;
        }
        self::$resuelta = true;

        $candidatas = [Config::obtener('openssl_conf'), getenv('OPENSSL_CONF') ?: null];

        $extDir = (string) ini_get('extension_dir');
        if ($extDir !== '') {
            $candidatas[] = dirname($extDir) . '/extras/ssl/openssl.cnf';
        }
        $ini = php_ini_loaded_file();
        if (is_string($ini) && $ini !== '') {
            $candidatas[] = dirname($ini) . '/extras/ssl/openssl.cnf';
        }

        foreach ($candidatas as $c) {
            if (is_string($c) && $c !== '' && is_file($c)) {
                return self::$ruta = $c;
            }
        }
        return self::$ruta = null;
    }

    /** Publica la ruta en OPENSSL_CONF (la usan openssl_pkcs7_sign y TCPDF). */
    public static function aplicar(): void
    {
        $ruta = self::ruta();
        if ($ruta !== null) {
            putenv('OPENSSL_CONF=' . $ruta);
        }
    }

    /** Añade 'config' a las opciones de las funciones openssl_pkey_* y openssl_csr_*. */
    public static function opciones(array $extra = []): array
    {
        $ruta = self::ruta();
        if ($ruta !== null) {
            $extra['config'] = $ruta;
        }
        return $extra;
    }
}
