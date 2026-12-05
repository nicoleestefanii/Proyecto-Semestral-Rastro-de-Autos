<?php
/** Secciones o categorías según la ubicación de las partes. */
final class CategoriaController extends Controller
{
    private CategoriaModelo $categorias;

    public function __construct()
    {
        $this->categorias = new CategoriaModelo();
    }

    public function accionIndex(): void
    {
        $this->exigirPermiso('categorias');
        $this->render('categorias/index', ['categorias' => $this->categorias->listar()]);
    }

    public function accionCrear(): void
    {
        $this->exigirPermiso('categorias', 'crear');
        $this->formulario(null);
    }

    public function accionEditar(): void
    {
        $this->exigirPermiso('categorias', 'editar');
        $this->formulario(Sanitizador::entero($_GET['id'] ?? 0));
    }

    private function formulario(?int $id): void
    {
        $c = ['nombre' => '', 'seccion' => '', 'descripcion' => ''];
        if ($id !== null) {
            $c = $this->categorias->obtener($id) ?? throw new HttpException('Categoría no encontrada.', 404);
        }
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $c = array_merge($c, ['nombre' => $this->post('nombre', 60), 'seccion' => $this->post('seccion', 80),
                                  'descripcion' => $this->post('descripcion', 200)]);
            if (!Sanitizador::esNombre($c['nombre'], 3, 60)) { $errores[] = 'Nombre de categoría no válido.'; }
            if ($c['seccion'] !== '' && !Sanitizador::esNombre($c['seccion'], 2, 80)) { $errores[] = 'Sección no válida.'; }
            if ($this->categorias->existeNombre($c['nombre'], $id)) { $errores[] = 'Ya existe una categoría con ese nombre.'; }
            if (!$errores) {
                $id === null ? $this->categorias->crear($c) : $this->categorias->actualizar($id, $c);
                $this->flash('exito', 'Categoría guardada.');
                $this->redirigir('categoria/index');
            }
        }
        $this->render('categorias/form', ['c' => $c, 'errores' => $errores, 'id' => $id]);
    }

    public function accionEstado(): void
    {
        $this->exigirPermiso('categorias', 'editar');
        $this->exigirPost();
        $id = Sanitizador::entero($_POST['id'] ?? 0);
        $c  = $this->categorias->obtener($id) ?? throw new HttpException('Categoría no encontrada.', 404);
        $this->categorias->cambiarEstado($id, (int) $c['activo'] === 1 ? 0 : 1);
        $this->flash('exito', 'Estado actualizado.');
        $this->redirigir('categoria/index');
    }

    public function accionEliminar(): void
    {
        $this->exigirPermiso('categorias', 'eliminar');
        $this->exigirPost();
        $id = Sanitizador::entero($_POST['id'] ?? 0);
        if ($this->categorias->totalPartes($id) > 0) {
            $this->flash('error', 'La categoría tiene partes registradas; deshabilítala en lugar de eliminarla.');
        } else {
            $this->categorias->eliminar($id);
            $this->flash('exito', 'Categoría eliminada.');
        }
        $this->redirigir('categoria/index');
    }
}
