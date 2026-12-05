<?php
/** Token CSRF por sesión (OWASP A01). */
final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function campo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . Sanitizador::escapar(self::token()) . '">';
    }

    public static function validar(?string $recibido): bool
    {
        return is_string($recibido) && isset($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $recibido);
    }
}
