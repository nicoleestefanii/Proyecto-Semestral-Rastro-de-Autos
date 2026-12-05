<?php
/**
 * Firma digital RSA-SHA256 (OpenSSL).
 * contexto['llave_privada'] para transformar(); contexto['llave_publica'] para verificar().
 */
final class FirmaRsa implements ServicioCriptografico
{
    public function transformar(string $datos, array $contexto = []): string
    {
        $pem = $contexto['llave_privada'] ?? null;
        if (!is_string($pem) || $pem === '') {
            throw new InvalidArgumentException('Falta la llave privada para firmar.');
        }
        $llave = openssl_pkey_get_private($pem);
        if ($llave === false) {
            throw new RuntimeException('La llave privada no es válida.');
        }
        if (!openssl_sign($datos, $firma, $llave, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('No se pudo generar la firma digital.');
        }
        return base64_encode($firma);
    }

    public function verificar(string $datos, string $resultado, array $contexto = []): bool
    {
        $pem = $contexto['llave_publica'] ?? null;
        if (!is_string($pem) || $pem === '') {
            return false;
        }
        $llave = openssl_pkey_get_public($pem);
        $bin   = base64_decode($resultado, true);
        if ($llave === false || $bin === false) {
            return false;
        }
        return openssl_verify($datos, $bin, $llave, OPENSSL_ALGO_SHA256) === 1;
    }

    public function algoritmo(): string
    {
        return 'RSA-SHA256';
    }
}
