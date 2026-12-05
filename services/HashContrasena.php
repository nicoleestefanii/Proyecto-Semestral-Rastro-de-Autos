<?php
/** Hash de contraseñas: Argon2id si existe, bcrypt como respaldo. */
final class HashContrasena implements ServicioCriptografico
{
    public function transformar(string $datos, array $contexto = []): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($datos, $algo);
    }

    public function verificar(string $datos, string $resultado, array $contexto = []): bool
    {
        return password_verify($datos, $resultado);
    }

    public function algoritmo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt';
    }
}
