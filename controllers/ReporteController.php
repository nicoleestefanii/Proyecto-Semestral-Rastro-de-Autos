<?php
/** Reportes de inventario (Excel) y estadísticas de ventas. */
final class ReporteController extends Controller
{
    private VentaModelo $ventas;

    public function __construct()
    {
        $this->ventas = new VentaModelo();
    }

    public function accionIndex(): void
    {
        $this->exigirPermiso('reportes');
        $anio = $this->anioSolicitado();
        $this->render('reportes/index', [
            'anio' => $anio, 'anios' => $this->aniosDisponibles($anio),
            'porMes' => $this->ventas->ventasPorMes($anio),
            'porCategoria' => $this->ventas->totalPorCategoria($anio),
            'masVendidas' => $this->ventas->masVendidas($anio),
            'categorias' => (new CategoriaModelo())->listar(),
            'excel' => ExportadorExcel::disponible(),
        ]);
    }

    public function accionInventario(): void
    {
        $this->exigirPermiso('reportes');
        $this->exigirExcel();
        $catId = Sanitizador::entero($_GET['categoria_id'] ?? 0);
        $cat   = $catId ? (new CategoriaModelo())->obtener($catId) : null;
        if ($catId && $cat === null) {
            throw new HttpException('Categoría no encontrada.', 404);
        }
        (new ExportadorExcel())->inventario($this->ventas->inventarioActual($catId ?: null),
            $cat ? 'Categoría ' . $cat['nombre'] : 'Todas las categorías');
    }

    public function accionVentas(): void
    {
        $this->exigirPermiso('reportes');
        $this->exigirExcel();
        $anio = $this->anioSolicitado();
        (new ExportadorExcel())->ventas($anio, $this->ventas->ventasPorMes($anio),
            $this->ventas->totalPorCategoria($anio), $this->ventas->masVendidas($anio));
    }

    private function exigirExcel(): void
    {
        if (!ExportadorExcel::disponible()) {
            throw new HttpException('Falta PhpSpreadsheet. Ejecuta «composer install» en la carpeta del proyecto.', 500);
        }
    }

    private function anioSolicitado(): int
    {
        $a = Sanitizador::entero($_GET['anio'] ?? (int) date('Y'));
        return ($a >= 2000 && $a <= 2100) ? $a : (int) date('Y');
    }

    private function aniosDisponibles(int $actual): array
    {
        $a = $this->ventas->aniosConVentas();
        $a[] = (int) date('Y');
        $a[] = $actual;
        $a = array_unique($a);
        rsort($a);
        return $a;
    }
}
