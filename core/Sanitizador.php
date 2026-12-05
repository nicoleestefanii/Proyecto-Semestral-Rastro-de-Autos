<?php
/**
 * Sanitiza y valida datos de entrada. Todos los controladores pasan por
 * esta clase (DRY): ningún $_POST/$_GET se usa directamente.
 */
final class Sanitizador
{
    public static function texto(mixed $v, int $max = 255): string
    {
        $v = trim((string) $v);
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
        $v = strip_tags($v);
        return mb_substr($v, 0, $max);
    }

    public static function entero(mixed $v, int $defecto = 0): int
    {
        $r = filter_var($v, FILTER_VALIDATE_INT);
        return $r === false ? $defecto : (int) $r;
    }

    public static function decimal(mixed $v, float $defecto = 0.0): float
    {
        $r = filter_var($v, FILTER_VALIDATE_FLOAT);
        return $r === false ? $defecto : round((float) $r, 2);
    }

    public static function email(mixed $v): string
    {
        return mb_strtolower(trim((string) filter_var($v, FILTER_SANITIZE_EMAIL)));
    }

    /** Escapa para HTML (OWASP A03: XSS). */
    public static function escapar(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // ------------------------- validaciones -------------------------

    public static function esEmail(string $v): bool
    {
        return (bool) filter_var($v, FILTER_VALIDATE_EMAIL) && mb_strlen($v) <= 120;
    }

    public static function esUsuario(string $v): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9._-]{4,30}$/', $v);
    }

    public static function esNombre(string $v, int $min = 2, int $max = 100): bool
    {
        $l = mb_strlen($v);
        return $l >= $min && $l <= $max && (bool) preg_match('/^[\p{L}\p{N} .,\'\/()-]+$/u', $v);
    }

    public static function esTelefono(string $v): bool
    {
        return $v === '' || (bool) preg_match('/^[0-9+() -]{7,20}$/', $v);
    }

    public static function esAnio(int $v): bool
    {
        return $v >= 1950 && $v <= (int) date('Y') + 1;
    }

    /** Mínimo 8 caracteres, mayúscula, minúscula, número y símbolo. */
    public static function esPasswordSegura(string $v): bool
    {
        return mb_strlen($v) >= 8 && mb_strlen($v) <= 72
            && preg_match('/[A-Z]/', $v) && preg_match('/[a-z]/', $v)
            && preg_match('/\d/', $v) && preg_match('/[^A-Za-z0-9]/', $v);
    }

    public static function mensajePassword(): string
    {
        return 'La contraseña debe tener entre 8 y 72 caracteres, con mayúscula, minúscula, número y símbolo.';
    }

    public static function esBinario(mixed $v): bool
    {
        return in_array((string) $v, ['0', '1'], true);
    }
}
