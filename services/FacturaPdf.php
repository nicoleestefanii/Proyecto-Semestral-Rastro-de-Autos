<?php
/**
 * Factura en PDF/A firmada digitalmente con TCPDF (basado en el ejemplo 052
 * de TCPDF: firma con certificado X.509 mediante OpenSSL).
 * TCPDF se instala con Composer (tecnickcom/tcpdf).
 */
final class FacturaPdf
{
    public static function disponible(): bool
    {
        return class_exists('TCPDF');
    }

    /** @return array{archivo:string, sha256:string} */
    public function generar(array $venta): array
    {
        if (!self::disponible()) {
            throw new FirmaException('Falta TCPDF. Ejecuta «composer install» en la carpeta del proyecto.');
        }
        try {
            GestorCertificado::asegurar();   // lo crea si falta o si su clave no coincide
        } catch (RuntimeException $e) {
            throw new FirmaException('Falta el certificado del sistema y no se pudo generar: ' . $e->getMessage());
        }
        $crt   = (string) Config::obtener('certificado.crt');
        $llave = (string) Config::obtener('certificado.llave');

        $itbmsPct = (int) round((float) Config::obtener('app.itbms') * 100);
        $numero   = 'F-' . str_pad((string) $venta['id'], 6, '0', STR_PAD_LEFT);

        // PDF/A-1b (último parámetro) + firma digital
        $pdf = new TCPDF('P', 'mm', 'LETTER', true, 'UTF-8', false, 1);
        $pdf->SetCreator(Config::obtener('app.nombre'));
        $pdf->SetAuthor(Config::obtener('app.nombre'));
        $pdf->SetTitle('Factura ' . $numero);
        $pdf->SetSubject('Factura de venta de partes de autos');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 20);

        // Se pasa el contenido PEM (no 'file://ruta') para evitar problemas con rutas de Windows.
        $certPem  = file_get_contents($crt);
        $llavePem = file_get_contents($llave);
        if ($certPem === false || $llavePem === false) {
            throw new FirmaException('No se pudo leer el certificado del sistema.');
        }
        $pdf->setSignature(
            $certPem,
            $llavePem,
            (string) Config::obtener('certificado.clave'),
            '',
            2,
            [
                'Name'        => (string) Config::obtener('app.nombre'),
                'Location'    => 'Panamá',
                'Reason'      => 'Emisión de factura ' . $numero,
                'ContactInfo' => (string) Config::obtener('app.nombre'),
            ]
        );

        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 10);
        $pdf->writeHTML($this->html($venta, $numero, $itbmsPct), true, false, true, false, '');

        // Recuadro visible con los datos de la firma; la firma digital real
        // (setSignature) se asocia a esta misma área con setSignatureAppearance.
        $yFirma = $pdf->GetY() + 8;
        $pdf->SetFont('dejavusans', '', 8);
        $pdf->SetXY(15, $yFirma);
        $pdf->MultiCell(90, 22,
            "Firmado digitalmente por: " . Config::obtener('app.nombre') . "\n"
            . "Factura: " . $numero . "\n"
            . "Fecha de emisión: " . date('d/m/Y H:i') . "\n"
            . "Algoritmo: RSA / SHA-256 (PDF/A)",
            1, 'L', false, 1, '', '', true, 0, false, true, 22, 'M');
        $pdf->setSignatureAppearance(15, $yFirma, 90, 22);

        $dir = (string) Config::obtener('rutas.facturas');
        if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
            throw new RuntimeException('No existe la carpeta de facturas.');
        }
        $archivo = 'factura_' . str_pad((string) $venta['id'], 6, '0', STR_PAD_LEFT) . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $pdf->Output($dir . '/' . $archivo, 'F');

        return ['archivo' => $archivo, 'sha256' => hash_file('sha256', $dir . '/' . $archivo)];
    }

    private function html(array $v, string $numero, int $pct): string
    {
        $fecha = date('d/m/Y H:i', strtotime($v['fecha']));
        $filas = '';
        foreach ($v['detalle'] as $i => $d) {
            $bg = $i % 2 ? '#FFF4F0' : '#FFFFFF';
            $filas .= '<tr bgcolor="' . $bg . '"><td width="8%">' . ($i + 1) . '</td>'
                . '<td width="42%">' . e($d['nombre_parte']) . '</td>'
                . '<td width="12%" align="right">' . (int) $d['cantidad'] . '</td>'
                . '<td width="19%" align="right">' . dinero($d['precio_unitario']) . '</td>'
                . '<td width="19%" align="right">' . dinero($d['subtotal']) . '</td></tr>';
        }
        $nombre = e(Config::obtener('app.nombre'));
        return <<<HTML
<h1 style="color:#9B4A5A;">{$nombre}</h1>
<p><b>Factura No.:</b> {$numero}<br><b>Fecha de venta:</b> {$fecha}</p>
<p><b>Cliente:</b> {$this->e($v['cliente'])}<br><b>Correo:</b> {$this->e($v['cliente_email'])}</p>
<br>
<table cellpadding="5" border="0.4" bordercolor="#D3B8B1">
<tr bgcolor="#D98B84" style="color:#2B1D1D;"><th width="8%">#</th><th width="42%">Descripción</th>
<th width="12%" align="right">Cant.</th><th width="19%" align="right">P. unitario</th><th width="19%" align="right">Subtotal</th></tr>
{$filas}
</table>
<br>
<table cellpadding="4" border="0">
<tr><td width="70%" align="right"><b>Subtotal</b></td><td width="30%" align="right">{$this->d($v['subtotal'])}</td></tr>
<tr><td align="right"><b>ITBMS ({$pct} %)</b></td><td align="right">{$this->d($v['itbms'])}</td></tr>
<tr><td align="right"><b>TOTAL</b></td><td align="right"><b>{$this->d($v['total'])}</b></td></tr>
</table>
<p style="font-size:8pt;color:#6F5B56;">Documento firmado digitalmente (PDF/A). La validez de la firma puede comprobarse con cualquier lector de PDF.</p>
HTML;
    }

    private function e(mixed $v): string
    {
        return e($v);
    }

    private function d(mixed $v): string
    {
        return dinero($v);
    }
}