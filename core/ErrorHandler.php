<?php
/**
 * Control de errores global: registra en storage/logs y muestra una
 * página amigable sin revelar rutas, SQL ni trazas (OWASP A05/A09).
 */
final class ErrorHandler
{
    public static function registrar(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', Config::obtener('app.debug') ? '1' : '0');
        set_error_handler([self::class, 'alError']);
        set_exception_handler([self::class, 'alExcepcion']);
    }

    public static function alError(int $nivel, string $msg, string $archivo, int $linea): bool
    {
        if (!(error_reporting() & $nivel)) {
            return false;
        }
        throw new ErrorException($msg, 0, $nivel, $archivo, $linea);
    }

    public static function alExcepcion(Throwable $e): void
    {
        self::log($e);
        if (!headers_sent()) {
            http_response_code($e instanceof HttpException ? $e->getCode() : 500);
        }
        $codigo  = $e instanceof HttpException ? $e->getCode() : 500;
        $mensaje = $e instanceof HttpException ? $e->getMessage()
                 : 'Ocurrió un error inesperado. El incidente fue registrado.';
        $detalle = Config::obtener('app.debug') ? $e->getMessage() : '';
        $base    = Config::obtener('app.url_base');
        require Config::obtener('rutas.base') . '/views/errores/error.php';
        exit;
    }

    public static function log(Throwable $e): void
    {
        $dir = Config::obtener('rutas.logs');
        if (!is_dir($dir)) {
            return;
        }
        $linea = sprintf("[%s] %s: %s en %s:%d\n", date('Y-m-d H:i:s'), get_class($e),
            $e->getMessage(), basename($e->getFile()), $e->getLine());
        @file_put_contents($dir . '/app.log', $linea, FILE_APPEND | LOCK_EX);
    }
}
