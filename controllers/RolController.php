<?php
/** Roles y permisos (alcance por módulo: ver, crear, editar, eliminar). */
final class RolController extends Controller
{
    private RolModelo $roles;

    public function __construct()
    {
        $this->roles = new RolModelo();
    }

    public function accionIndex(): void
    {
        $this->exigirPermiso('roles');
        $this->render('roles/index', ['roles' => $this->roles->listar()]);
    }

    public function accionCrear(): void
    {
        $this->exigirPermiso('roles', 'crear');
        $this->formulario(null);
    }

    public function accionEditar(): void
    {
        $this->exigirPermiso('roles', 'editar');
        $this->formulario(Sanitizador::entero($_GET['id'] ?? 0));
    }

    private function formulario(?int $id): void
    {
        $rol = ['id' => null, 'nombre' => '', 'descripcion' => '', 'activo' => 1];
        $permisos = [];
        if ($id !== null) {
            $rol = $this->roles->obtener($id) ?? throw new HttpException('Rol no encontrado.', 404);
            $permisos = $this->roles->permisos($id);
        }
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $nombre = $this->post('nombre', 50);
            $desc   = $this->post('descripcion', 200);
            $perms  = [];
            foreach ($this->roles->modulos() as $m) {
                foreach (RolModelo::ACCIONES as $a) {
                    $perms[$m['clave']][$a] = isset($_POST['perm'][$m['clave']][$a]);
                }
            }
            if ($id === 1) {   // el rol Administrador conserva control total
                foreach ($perms as $k => $_) {
                    $perms[$k] = array_fill_keys(RolModelo::ACCIONES, true);
                }
            }
            if (!Sanitizador::esNombre($nombre, 3, 50)) { $errores[] = 'Nombre de rol no válido.'; }
            if ($this->roles->existeNombre($nombre, $id)) { $errores[] = 'Ya existe un rol con ese nombre.'; }
            $rol = array_merge($rol, ['nombre' => $nombre, 'descripcion' => $desc]);
            $permisos = $perms;
            if (!$errores) {
                $this->roles->guardar($id, $nombre, $desc, $perms);
                $this->flash('exito', 'Rol guardado. Los cambios aplican en el próximo inicio de sesión de cada usuario.');
                $this->redirigir('rol/index');
            }
        }
        $this->render('roles/form', ['rol' => $rol, 'permisos' => $permisos, 'modulos' => $this->roles->modulos(),
            'errores' => $errores, 'bloqueado' => $id === 1]);
    }

    public function accionEstado(): void
    {
        $this->exigirPermiso('roles', 'editar');
        $this->exigirPost();
        $id  = Sanitizador::entero($_POST['id'] ?? 0);
        $rol = $this->roles->obtener($id) ?? throw new HttpException('Rol no encontrado.', 404);
        if ((int) $rol['activo'] === 1) {
            if ($id === 1 || $this->roles->usuariosActivosConRol($id) > 0) {
                $this->flash('error', 'No se puede deshabilitar: es el rol Administrador o tiene usuarios activos.');
                $this->redirigir('rol/index');
            }
            $this->roles->cambiarEstado($id, 0);
        } else {
            $this->roles->cambiarEstado($id, 1);
        }
        $this->flash('exito', 'Estado del rol actualizado.');
        $this->redirigir('rol/index');
    }
}
