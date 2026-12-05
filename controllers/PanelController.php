<?php
/** Menú principal (HOME) del panel administrativo. */
final class PanelController extends Controller
{
    public function accionIndex(): void
    {
        $s = $this->exigirStaff();
        $this->render('panel/index', ['staff' => $s]);
    }
}
