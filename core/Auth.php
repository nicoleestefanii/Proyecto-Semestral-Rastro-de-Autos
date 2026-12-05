<?php
/**
 * Sesiones y permisos. Dos contextos independientes:
 *   - 'staff'   : administradores y operadores
 *   - 'cliente' : compradores de la tienda pública
 */
final class Auth
{
    public static function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('RASTROSESS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // ---------------------------- staff ----------------------------

    public static function entrarStaff(array $usuario, array $permisos, ?string $llavePrivadaPem, ?int $llaveId): void
    {
        session_regenerate_id(true);
        $_SESSION['staff'] = [
            'id'       => (int) $usuario['id'],
            'nombre'   => $usuario['nombre'] . ' ' . $usuario['apellido'],
            'usuario'  => $usuario['usuario'],
            'rol'      => $usuario['rol_nombre'],
            'permisos' => $permisos,
            'llave_id' => $llaveId,
        ];
        // Llave privada "desbloqueada" con la contraseña: vive solo en la
        // sesión del servidor y se borra al salir.
        $_SESSION['llave_privada'] = $llavePrivadaPem;
    }

    public static function staff(): ?array
    {
        return $_SESSION['staff'] ?? null;
    }

    public static function llavePrivada(): ?string
    {
        return $_SESSION['llave_privada'] ?? null;
    }

    public static function puede(string $modulo, string $accion = 'ver'): bool
    {
        return !empty($_SESSION['staff']['permisos'][$modulo][$accion]);
    }

    public static function salirStaff(): void
    {
        unset($_SESSION['staff'], $_SESSION['llave_privada']);
        session_regenerate_id(true);
    }

    // ---------------------------- cliente ----------------------------

    public static function entrarCliente(array $cliente): void
    {
        session_regenerate_id(true);
        $_SESSION['cliente'] = [
            'id' => (int) $cliente['id'], 'nombre' => $cliente['nombre'], 'email' => $cliente['email'],
        ];
    }

    public static function cliente(): ?array
    {
        return $_SESSION['cliente'] ?? null;
    }

    public static function salirCliente(): void
    {
        unset($_SESSION['cliente'], $_SESSION['carrito']);
        session_regenerate_id(true);
    }
}
