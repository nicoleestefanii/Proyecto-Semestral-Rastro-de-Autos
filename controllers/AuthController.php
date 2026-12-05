<?php
/** Inicio y cierre de sesión del personal (administradores y operadores). */
final class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;
    private const MSG_INVALIDO = 'Usuario o contraseña incorrectos.';

    public function accionLogin(): void
    {
        if (Auth::staff() !== null) {
            $this->redirigir('panel/index');
        }
        $error = null;
        $usuario = '';
        if ($this->esPost()) {
            try {
                $this->exigirPost();
                $usuario = $this->post('usuario', 30);
                $clave   = (string) ($_POST['clave'] ?? '');
                $error   = $this->autenticar($usuario, $clave);
                if ($error === null) {
                    $this->redirigir('panel/index');
                }
            } catch (HttpException $e) {
                $error = $e->getMessage();
            } catch (PDOException | RuntimeException $e) {
                ErrorHandler::log($e);
                $error = 'No se pudo iniciar sesión en este momento. Inténtalo más tarde.';
            }
        }
        $this->render('auth/login', ['error' => $error, 'usuario' => $usuario], 'simple');
    }

    /** @return string|null mensaje de error, o null si el acceso fue concedido */
    private function autenticar(string $login, string $clave): ?string
    {
        if ($login === '' || $clave === '') {
            return 'Ingresa tu usuario y contraseña.';
        }
        $usuarios = new UsuarioModelo();
        $hash     = FabricaCriptografica::hashContrasena();
        $u        = $usuarios->buscarPorLogin($login);

        if ($u === null) {
            $hash->transformar($clave);   // costo similar al de verificar: no revela si el usuario existe
            return self::MSG_INVALIDO;
        }
        if (!empty($u['bloqueado_hasta']) && strtotime($u['bloqueado_hasta']) > time()) {
            return 'Cuenta bloqueada temporalmente por intentos fallidos. Inténtalo en unos minutos.';
        }
        if (!$hash->verificar($clave, $u['password_hash'])) {
            $usuarios->registrarFallo((int) $u['id'], self::MAX_INTENTOS, self::MINUTOS_BLOQUEO);
            return self::MSG_INVALIDO;
        }
        if (!(int) $u['activo']) {
            return 'Tu usuario está deshabilitado. Contacta al administrador.';
        }

        $usuarios->reiniciarFallos((int) $u['id']);
        $permisos = (new RolModelo())->permisos((int) $u['rol_id']);

        // Desbloquea la llave privada con la contraseña (queda solo en la sesión)
        $llave = (new LlaveModelo())->activaDe((int) $u['id']);
        $pem   = null;
        if ($llave !== null) {
            $pem = (new GestorLlaves(new LlaveModelo()))->desbloquear($llave, $clave);
        }
        Auth::entrarStaff($u, $permisos, $pem, $llave ? (int) $llave['id'] : null);
        if ($llave !== null && $pem === null) {
            $this->flash('info', 'Ingresaste, pero tu llave de firma no pudo desbloquearse. No podrás firmar registros hasta restablecerla.');
        }
        return null;
    }

    public function accionLogout(): void
    {
        $this->exigirPost();
        Auth::salirStaff();
        $this->redirigir('auth/login');
    }
}
