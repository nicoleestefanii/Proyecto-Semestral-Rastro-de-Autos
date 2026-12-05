<?php
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Genera los reportes .xlsx con PhpSpreadsheet (instalado con Composer). */
final class ExportadorExcel
{
    private const AZUL = '1F4E79';

    public static function disponible(): bool
    {
        return class_exists(Spreadsheet::class);
    }

    public function inventario(array $filas, string $filtro): void
    {
        $libro = new Spreadsheet();
        $hoja  = $libro->getActiveSheet()->setTitle('Inventario');
        $hoja->setCellValue('A1', 'Inventario actual - ' . Config::obtener('app.nombre'));
        $hoja->setCellValue('A2', 'Filtro: ' . $filtro . ' | Generado: ' . date('d/m/Y H:i'));
        $this->tabla($hoja, 4,
            ['ID', 'Parte', 'Categoría', 'Sección', 'Marca', 'Modelo', 'Año', 'Precio', 'Existencia', 'Valor', 'Estado', 'Creada'],
            array_map(static fn(array $f) => [
                $f['id'], $f['nombre'], $f['categoria'], $f['seccion'], $f['marca'], $f['modelo'], (int) $f['anio'],
                (float) $f['precio'], (int) $f['cantidad'], (float) $f['valor'],
                (int) $f['activo'] ? 'Activa' : 'Deshabilitada', $f['creado_en'],
            ], $filas), ['H', 'J']);
        $fin = 4 + count($filas);
        $hoja->setCellValue('I' . ($fin + 1), 'Total');
        $hoja->setCellValue('J' . ($fin + 1), $filas ? '=SUM(J5:J' . $fin . ')' : 0);
        $hoja->getStyle('I' . ($fin + 1) . ':J' . ($fin + 1))->getFont()->setBold(true);
        $hoja->getStyle('J' . ($fin + 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $this->enviar($libro, 'inventario_' . date('Ymd_His') . '.xlsx');
    }

    public function ventas(int $anio, array $porMes, array $porCategoria, array $masVendidas): void
    {
        $libro = new Spreadsheet();
        $h1 = $libro->getActiveSheet()->setTitle('Ventas por mes');
        $h1->setCellValue('A1', "Ventas por mes - $anio");
        $this->tabla($h1, 3, ['Mes', 'Ventas', 'Unidades', 'Subtotal', 'ITBMS 7%', 'Total'],
            array_map(static fn(array $f) => [$f['mes'], (int) $f['ventas'], (int) $f['unidades'],
                (float) $f['subtotal'], (float) $f['itbms'], (float) $f['total']], $porMes), ['D', 'E', 'F']);

        $h2 = $libro->createSheet()->setTitle('Total por categoría');
        $h2->setCellValue('A1', "Total vendido por categoría - $anio");
        $this->tabla($h2, 3, ['Categoría', 'Unidades', 'Total (sin ITBMS)'],
            array_map(static fn(array $f) => [$f['categoria'], (int) $f['unidades'], (float) $f['total']], $porCategoria), ['C']);

        $h3 = $libro->createSheet()->setTitle('Más vendidas');
        $h3->setCellValue('A1', "Partes más vendidas - $anio");
        $this->tabla($h3, 3, ['Parte', 'Categoría', 'Unidades', 'Total (sin ITBMS)'],
            array_map(static fn(array $f) => [$f['nombre_parte'], $f['categoria'], (int) $f['unidades'], (float) $f['total']], $masVendidas), ['D']);

        $libro->setActiveSheetIndex(0);
        $this->enviar($libro, "estadisticas_ventas_$anio.xlsx");
    }

    private function tabla(Worksheet $hoja, int $filaInicio, array $encabezados, array $filas, array $colsDinero): void
    {
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ultima = chr(ord('A') + count($encabezados) - 1);
        foreach ($encabezados as $i => $t) {
            $hoja->setCellValue(chr(ord('A') + $i) . $filaInicio, $t);
        }
        $enc = $hoja->getStyle("A{$filaInicio}:{$ultima}{$filaInicio}");
        $enc->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $enc->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::AZUL);

        $r = $filaInicio + 1;
        foreach ($filas as $fila) {
            foreach (array_values($fila) as $i => $v) {
                $hoja->setCellValue(chr(ord('A') + $i) . $r, $v);
            }
            $r++;
        }
        foreach ($colsDinero as $c) {
            $hoja->getStyle("{$c}" . ($filaInicio + 1) . ":{$c}" . max($r, $filaInicio + 1))
                 ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (range('A', $ultima) as $c) {
            $hoja->getColumnDimension($c)->setAutoSize(true);
        }
        $hoja->freezePane('A' . ($filaInicio + 1));
    }

    private function enviar(Spreadsheet $libro, string $nombre): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Cache-Control: max-age=0');
        (new Xlsx($libro))->save('php://output');
        exit;
    }
}
