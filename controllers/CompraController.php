<?php
/** Confirmación de compra, descuento de inventario y factura PDF firmada. */
final class CompraController extends Controller
{
    public function accionConfirmar(): void
    {
        $this->exigirPost();
        $cliente = $this->exigirCliente();
        $carrito = $_SESSION['carrito'] ?? [];
        if (!$carrito) {
            $this->flash('error', 'Tu carrito está vacío.');
            $this->redirigir('tienda/catalogo');
        }
        $ventas = new VentaModelo();
        try {
            $ventaId = $ventas->registrar($cliente['id'], array_map('intval', $carrito), (float) Config::obtener('app.itbms'));
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir('carrito/ver');
        } catch (PDOException $e) {
            ErrorHandler::log($e);
            $this->flash('error', 'No se pudo registrar la compra. Intenta nuevamente.');
            $this->redirigir('carrito/ver');
        }
        unset($_SESSION['carrito']);
        $this->generarFactura($ventas, $ventaId, $cliente['id']);
        $this->redirigir('compra/exito', ['id' => $ventaId]);
    }

    public function accionExito(): void
    {
        $c = $this->exigirCliente();
        $v = (new VentaModelo())->obtener(Sanitizador::entero($_GET['id'] ?? 0), $c['id'])
            ?? throw new HttpException('Compra no encontrada.', 404);
        $this->render('compra/exito', ['v' => $v], 'tienda');
    }

    public function accionMis(): void
    {
        $c = $this->exigirCliente();
        $this->render('compra/mis', ['ventas' => (new VentaModelo())->deCliente($c['id'])], 'tienda');
    }

    /** Descarga la factura (solo su dueño). Si no se pudo generar antes, se reintenta. */
    public function accionFactura(): void
    {
        $c = $this->exigirCliente();
        $ventas = new VentaModelo();
        $id = Sanitizador::entero($_GET['id'] ?? 0);
        $v  = $ventas->obtener($id, $c['id']) ?? throw new HttpException('Compra no encontrada.', 404);
        if (empty($v['factura_pdf'])) {
            $this->generarFactura($ventas, $id, $c['id']);
            $v = $ventas->obtener($id, $c['id']);
        }
        $ruta = Config::obtener('rutas.facturas') . '/' . basename((string) $v['factura_pdf']);
        if (empty($v['factura_pdf']) || !is_file($ruta)) {
            $this->flash('error', 'La factura aún no está disponible.');
            $this->redirigir('compra/mis');
        }
        if (!hash_equals((string) $v['factura_sha256'], hash_file('sha256', $ruta))) {
            throw new HttpException('La factura no superó la verificación de integridad.', 500);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="factura_' . $id . '.pdf"');
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;
    }

    private function generarFactura(VentaModelo $ventas, int $ventaId, int $clienteId): void
    {
        try {
            $venta = $ventas->obtener($ventaId, $clienteId);
            $r = (new FacturaPdf())->generar($venta);
            $ventas->guardarFactura($ventaId, $r['archivo'], $r['sha256']);
        } catch (Throwable $e) {
            // La venta ya está confirmada: se informa y la factura puede regenerarse.
            ErrorHandler::log($e);
            $this->flash('info', 'Tu compra fue registrada, pero la factura PDF no pudo generarse todavía. Podrás descargarla desde «Mis compras».');
        }
    }
}
