<?php
/** Cambio de contraseña (disponible para todos los usuarios del panel). */
final class PerfilController extends Controller
{
    public function accionPassword(): void
    {
        $s = $this->exigirStaff();
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $actual    = (string) ($_POST['actual'] ?? '');
            $nueva     = (string) ($_POST['nueva'] ?? '');
            $confirmar = (string) ($_POST['confirmar'] ?? '');

            $usuarios = new UsuarioModelo();
            $u = $usuarios->obtener($s['id']);
            $hash = FabricaCriptografica::hashContrasena();

            if ($u === null || !$hash->verificar($actual, $u['password_hash'])) {
                $errores[] = 'La contraseña actual no es correcta.';
            }
            if (!Sanitizador::esPasswordSegura($nueva)) {
                $errores[] = Sanitizador::mensajePassword();
            }
            if ($nueva !== $confirmar) {
                $errores[] = 'La confirmación no coincide con la nueva contraseña.';
            }
            if ($nueva === $actual && $nueva !== '') {
                $errores[] = 'La nueva contraseña debe ser distinta de la actual.';
            }
            if (!$errores) {
                $db = Database::obtener();
                $db->iniciarTransaccion();
                try {
                    $llave = (new LlaveModelo())->activaDe($s['id']);
                    if ($llave !== null && !(new GestorLlaves(new LlaveModelo()))->recifrar($llave, $actual, $nueva)) {
                        throw new RuntimeException('No se pudo re-proteger la llave de firma.');
                    }
                    $usuarios->cambiarPassword($s['id'], $hash->transformar($nueva));
                    $db->confirmar();
                    $this->flash('exito', 'Contraseña actualizada.');
                    $this->redirigir('panel/index');
                } catch (RuntimeException | PDOException $e) {
                    $db->revertir();
                    ErrorHandler::log($e);
                    $errores[] = 'No se pudo cambiar la contraseña. Intenta nuevamente.';
                }
            }
        }
        $this->render('perfil/password', ['errores' => $errores, 'staff' => $s]);
    }
}
