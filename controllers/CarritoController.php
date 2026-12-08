<?php
/** Carrito de compras del comprador (se guarda en la sesión; precios siempre desde la BD). */
final class CarritoController extends Controller
{
    public function accionVer(): void
    {
        $this->exigirCliente();
        $this->render('carrito/ver', $this->resumen(), 'tienda');
    }

    public function accionAgregar(): void
    {
        $this->exigirPost();
        $this->exigirCliente();
        $id   = Sanitizador::entero($_POST['id'] ?? 0);
        $cant = max(1, Sanitizador::entero($_POST['cantidad'] ?? 1, 1));
        $p    = (new ParteModelo())->obtener($id);
        if ($p === null || !(int) $p['activo'] || !(int) $p['categoria_activa'] || (int) $p['cantidad'] < 1) {
            $this->flash('error', 'La parte no está disponible.');
            $this->redirigir('tienda/catalogo');
        }
        $actual = $_SESSION['carrito'][$id] ?? 0;
        $nueva  = min($actual + $cant, (int) $p['cantidad']);
        $_SESSION['carrito'][$id] = $nueva;
        $this->flash($nueva < $actual + $cant ? 'info' : 'exito',
            $nueva < $actual + $cant ? 'Se ajustó la cantidad a las existencias disponibles.' : 'Agregado al carrito.');
        $this->redirigir('carrito/ver');
    }

    public function accionActualizar(): void
    {
        $this->exigirPost();
        $this->exigirCliente();
        $partes = (new ParteModelo())->porIds(array_keys($_SESSION['carrito'] ?? []));
        foreach (($_POST['cantidad'] ?? []) as $id => $c) {
            $id = Sanitizador::entero($id);
            $c  = Sanitizador::entero($c, 0);
            if (!isset($_SESSION['carrito'][$id]) || !isset($partes[$id])) {
                continue;
            }
            if ($c <= 0) {
                unset($_SESSION['carrito'][$id]);
            } else {
                $_SESSION['carrito'][$id] = min($c, (int) $partes[$id]['cantidad']);
            }
        }
        $this->flash('exito', 'Carrito actualizado.');
        $this->redirigir('carrito/ver');
    }

    public function accionQuitar(): void
    {
        $this->exigirPost();
        $this->exigirCliente();
        unset($_SESSION['carrito'][Sanitizador::entero($_POST['id'] ?? 0)]);
        $this->redirigir('carrito/ver');
    }

    /** Líneas del carrito con precios de la BD y totales con ITBMS. */
    public static function calcular(array $carrito): array
    {
        $partes = (new ParteModelo())->porIds(array_keys($carrito));
        $lineas = [];
        $subtotal = 0.0;
        foreach ($carrito as $id => $cant) {
            if (!isset($partes[$id])) {
                continue;
            }
            $p = $partes[$id];
            $sub = round((float) $p['precio'] * $cant, 2);
            $subtotal += $sub;
            $lineas[] = ['parte' => $p, 'cantidad' => $cant, 'subtotal' => $sub,
                         'disponible' => (int) $p['activo'] && (int) $p['cantidad'] >= $cant];
        }
        $subtotal = round($subtotal, 2);
        $itbms = round($subtotal * (float) Config::obtener('app.itbms'), 2);
        return ['lineas' => $lineas, 'subtotal' => $subtotal, 'itbms' => $itbms, 'total' => round($subtotal + $itbms, 2)];
    }

    private function resumen(): array
    {
        return self::calcular($_SESSION['carrito'] ?? []);
    }
}
