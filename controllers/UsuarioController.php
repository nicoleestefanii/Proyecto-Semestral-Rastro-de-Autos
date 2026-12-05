<?php
/** CRUD de usuarios administrativos/operadores (solo con permiso sobre «usuarios»). */
final class UsuarioController extends Controller
{
    private UsuarioModelo $usuarios;
    private RolModelo $roles;

    public function __construct()
    {
        $this->usuarios = new UsuarioModelo();
        $this->roles    = new RolModelo();
    }

    public function accionIndex(): void
    {
        $this->exigirPermiso('usuarios');
        $q = $this->get('q', 60);
        $this->render('usuarios/index', ['usuarios' => $this->usuarios->listar($q), 'q' => $q]);
    }

    public function accionCrear(): void
    {
        $this->exigirPermiso('usuarios', 'crear');
        $datos = ['nombre' => '', 'apellido' => '', 'usuario' => '', 'email' => '', 'rol_id' => 0];
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $datos = $this->leerFormulario();
            $clave = (string) ($_POST['clave'] ?? '');
            $errores = $this->validar($datos, null);
            if (!Sanitizador::esPasswordSegura($clave)) {
                $errores[] = Sanitizador::mensajePassword();
            }
            if (!$errores) {
                $db = Database::obtener();
                $db->iniciarTransaccion();
                try {
                    $id = $this->usuarios->crear($datos, FabricaCriptografica::hashContrasena()->transformar($clave));
                    (new GestorLlaves(new LlaveModelo()))->generarPar($id, $clave);
                    $db->confirmar();
                    $this->flash('exito', 'Usuario creado con su par de llaves de firma.');
                    $this->redirigir('usuario/index');
                } catch (Throwable $e) {
                    $db->revertir();
                    ErrorHandler::log($e);
                    $errores[] = 'No se pudo crear el usuario.';
                }
            }
        }
        $this->render('usuarios/form', ['u' => $datos, 'errores' => $errores, 'roles' => $this->roles->listar(true), 'modo' => 'crear']);
    }

    public function accionEditar(): void
    {
        $this->exigirPermiso('usuarios', 'editar');
        $id = Sanitizador::entero($_GET['id'] ?? 0);
        $u  = $this->usuarios->obtener($id) ?? throw new HttpException('Usuario no encontrado.', 404);
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $datos = $this->leerFormulario();
            $errores = $this->validar($datos, $id);
            if ((int) $u['rol_id'] !== $datos['rol_id'] && $id === Auth::staff()['id']) {
                $errores[] = 'No puedes cambiar tu propio rol.';
            }
            if (!$errores) {
                $this->usuarios->actualizar($id, $datos);
                $this->flash('exito', 'Usuario actualizado.');
                $this->redirigir('usuario/index');
            }
            $u = array_merge($u, $datos);
        }
        $this->render('usuarios/form', ['u' => $u, 'errores' => $errores, 'roles' => $this->roles->listar(true), 'modo' => 'editar']);
    }

    /** Habilitar / deshabilitar (Activo 1 / 0). */
    public function accionEstado(): void
    {
        $this->exigirPermiso('usuarios', 'editar');
        $this->exigirPost();
        $id = Sanitizador::entero($_POST['id'] ?? 0);
        $u  = $this->usuarios->obtener($id) ?? throw new HttpException('Usuario no encontrado.', 404);
        $nuevo = (int) $u['activo'] === 1 ? 0 : 1;

        if ($nuevo === 0) {
            if ($id === Auth::staff()['id']) {
                $this->flash('error', 'No puedes deshabilitar tu propio usuario.');
                $this->redirigir('usuario/index');
            }
            if ($u['rol_nombre'] === 'Administrador' && $this->usuarios->contarAdministradoresActivos() <= 1) {
                $this->flash('error', 'Debe existir al menos un administrador activo.');
                $this->redirigir('usuario/index');
            }
        }
        $this->usuarios->cambiarEstado($id, $nuevo);
        $this->flash('exito', $nuevo ? 'Usuario habilitado.' : 'Usuario deshabilitado.');
        $this->redirigir('usuario/index');
    }

    /**
     * El administrador asigna una contraseña nueva. Como la llave privada
     * solo se abre con la contraseña anterior, se genera un par nuevo; el
     * anterior queda inactivo y su llave pública se conserva para verificar
     * firmas históricas.
     */
    public function accionRestablecer(): void
    {
        $this->exigirPermiso('usuarios', 'editar');
        $id = Sanitizador::entero($_GET['id'] ?? 0);
        $u  = $this->usuarios->obtener($id) ?? throw new HttpException('Usuario no encontrado.', 404);
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $clave = (string) ($_POST['clave'] ?? '');
            if (!Sanitizador::esPasswordSegura($clave)) {
                $errores[] = Sanitizador::mensajePassword();
            }
            if (!$errores) {
                $db = Database::obtener();
                $db->iniciarTransaccion();
                try {
                    $this->usuarios->cambiarPassword($id, FabricaCriptografica::hashContrasena()->transformar($clave));
                    (new GestorLlaves(new LlaveModelo()))->generarPar($id, $clave);
                    $db->confirmar();
                    $this->flash('exito', 'Contraseña restablecida. Se generó un nuevo par de llaves de firma.');
                    $this->redirigir('usuario/index');
                } catch (Throwable $e) {
                    $db->revertir();
                    ErrorHandler::log($e);
                    $errores[] = 'No se pudo restablecer la contraseña.';
                }
            }
        }
        $this->render('usuarios/restablecer', ['u' => $u, 'errores' => $errores]);
    }

    private function leerFormulario(): array
    {
        return [
            'nombre'   => $this->post('nombre', 60),
            'apellido' => $this->post('apellido', 60),
            'usuario'  => $this->post('usuario', 30),
            'email'    => Sanitizador::email($_POST['email'] ?? ''),
            'rol_id'   => Sanitizador::entero($_POST['rol_id'] ?? 0),
        ];
    }

    private function validar(array $d, ?int $id): array
    {
        $e = [];
        if (!Sanitizador::esNombre($d['nombre'], 2, 60))   { $e[] = 'Nombre no válido.'; }
        if (!Sanitizador::esNombre($d['apellido'], 2, 60)) { $e[] = 'Apellido no válido.'; }
        if (!Sanitizador::esUsuario($d['usuario']))        { $e[] = 'El usuario debe tener 4–30 caracteres (letras, números, punto, guion).'; }
        if (!Sanitizador::esEmail($d['email']))            { $e[] = 'Correo electrónico no válido.'; }
        $rol = $this->roles->obtener($d['rol_id']);
        if ($rol === null || !(int) $rol['activo'])        { $e[] = 'Selecciona un rol válido.'; }
        if (!$e && ($dup = $this->usuarios->existe($d['usuario'], $d['email'], $id)) !== null) {
            $e[] = $dup;
        }
        return $e;
    }
}
