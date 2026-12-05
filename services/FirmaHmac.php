<?php
/** Respaldo cuando OpenSSL no está disponible: HMAC-SHA256 con secreto del servidor. */
final class FirmaHmac implements ServicioCriptografico
{
    public function __construct(private readonly string $secreto) {}

    public function transformar(string $datos, array $contexto = []): string
    {
        return hash_hmac('sha256', $datos, $this->secreto);
    }

    public function verificar(string $datos, string $resultado, array $contexto = []): bool
    {
        return hash_equals($this->transformar($datos), $resultado);
    }

    public function algoritmo(): string
    {
        return 'HMAC-SHA256';
    }
}
