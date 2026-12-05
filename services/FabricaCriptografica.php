<?php
/**
 * Selecciona la implementación adecuada según el entorno (resiliencia):
 * RSA si OpenSSL está activo; HMAC si no. El resto del sistema solo conoce
 * la interfaz ServicioCriptografico.
 */
final class FabricaCriptografica
{
    public static function hashContrasena(): ServicioCriptografico
    {
        return new HashContrasena();
    }

    public static function firma(): ServicioCriptografico
    {
        if (extension_loaded('openssl') && function_exists('openssl_sign')) {
            return new FirmaRsa();
        }
        return new FirmaHmac((string) Config::obtener('hmac_secreto'));
    }

    /** Devuelve el servicio que corresponde al algoritmo guardado con una firma. */
    public static function paraAlgoritmo(string $algoritmo): ServicioCriptografico
    {
        return match ($algoritmo) {
            'RSA-SHA256'  => new FirmaRsa(),
            'HMAC-SHA256' => new FirmaHmac((string) Config::obtener('hmac_secreto')),
            default       => throw new InvalidArgumentException('Algoritmo de firma desconocido.'),
        };
    }
}
