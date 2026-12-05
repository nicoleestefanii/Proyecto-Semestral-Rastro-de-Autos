<?php
/** Controlador base: render, redirecciones, CSRF, permisos y mensajes flash. */
abstract class Controller
{
    protected function url(string $ruta = '', array $params = []): string
    {
        return ruta($ruta, $params);
    }

    protected function redirigir(string $ruta, array $params = []): never
    {
        header('Location: ' . $this->url($ruta, $params));
        exit;
    }

    protected function render(string $vista, array $datos = [], string $layout = 'panel'): void
    {
        $base = Config::obtener('rutas.base') . '/views/';
        extract($datos, EXTR_SKIP);
        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);
        $self = $this;
        ob_start();
        require $base . $vista . '.php';
        $contenido = ob_get_clean();
        require $base . 'layout/' . $layout . '.php';
    }

    protected function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    protected function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function exigirPost(): void
    {
        if (!$this->esPost()) {
            throw new HttpException('Método no permitido.', 405);
        }
        if (!Csrf::validar($_POST['_csrf'] ?? null)) {
            throw new HttpException('Token de seguridad inválido. Recarga la página e inténtalo de nuevo.', 400);
        }
    }

    // ----- control de acceso -----

    protected function exigirStaff(): array
    {
        $s = Auth::staff();
        if ($s === null) {
            $this->redirigir('auth/login');
        }
        return $s;
    }

    protected function exigirPermiso(string $modulo, string $accion = 'ver'): array
    {
        $s = $this->exigirStaff();
        if (!Auth::puede($modulo, $accion)) {
            throw new HttpException('No tienes permiso para acceder a esta sección.', 403);
        }
        return $s;
    }

    protected function exigirCliente(): array
    {
        $c = Auth::cliente();
        if ($c === null) {
            $this->flash('info', 'Inicia sesión para continuar con tu compra.');
            $this->redirigir('tienda/login');
        }
        return $c;
    }

    protected function post(string $clave, int $max = 255): string
    {
        return Sanitizador::texto($_POST[$clave] ?? '', $max);
    }

    protected function get(string $clave, int $max = 255): string
    {
        return Sanitizador::texto($_GET[$clave] ?? '', $max);
    }
}
