<?php
/** Funciones auxiliares para las vistas. */

function e(mixed $v): string
{
    return Sanitizador::escapar($v);
}

function ruta(string $r = '', array $params = []): string
{
    $q = $r === '' ? '' : '?' . http_build_query(['r' => $r] + $params);
    return Config::obtener('app.url_base') . '/index.php' . $q;
}

function asset(string $archivo): string
{
    return Config::obtener('app.url_base') . '/' . ltrim($archivo, '/');
}

function dinero(mixed $v): string
{
    return 'B/. ' . number_format((float) $v, 2, '.', ',');
}

function puede(string $modulo, string $accion = 'ver'): bool
{
    return Auth::puede($modulo, $accion);
}

function csrf(): string
{
    return Csrf::campo();
}

function checked(bool $c): string
{
    return $c ? 'checked' : '';
}

function selected(bool $c): string
{
    return $c ? 'selected' : '';
}

/** Enlaces de paginación conservando los filtros. */
function paginador(int $pagina, int $paginas, string $ruta, array $params = []): string
{
    if ($paginas <= 1) {
        return '';
    }
    unset($params['p']);
    $h = '<nav class="paginador" aria-label="Paginación">';
    for ($i = 1; $i <= $paginas; $i++) {
        $h .= $i === $pagina
            ? '<span class="pag actual">' . $i . '</span>'
            : '<a class="pag" href="' . e(ruta($ruta, $params + ['p' => $i])) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

function rutaActual(): string
{
    return (string) ($_GET['r'] ?? '');
}
