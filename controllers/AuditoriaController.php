<?php
/** Auditoría: verifica las firmas digitales guardadas (no repudio). */
final class AuditoriaController extends Controller
{
    public function accionIndex(): void
    {
        $this->exigirPermiso('auditoria');
        $filas = (new FirmaModelo())->listar(100);
        foreach ($filas as &$f) {
            try {
                $f['valida'] = FirmadorRegistros::verificar($f);
            } catch (Throwable) {
                $f['valida'] = false;
            }
        }
        unset($f);
        $this->render('auditoria/index', ['firmas' => $filas]);
    }
}
