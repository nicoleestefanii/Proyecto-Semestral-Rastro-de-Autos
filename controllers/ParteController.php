<?php
/** Módulo de inventario de partes de autos (CRUD + búsqueda + imágenes + firma digital). */
final class ParteController extends Controller
{
    private const POR_PAGINA = 15;

    private ParteModelo $partes;
    private CategoriaModelo $categorias;
    private ManejadorImagenes $imagenes;
    private FirmadorRegistros $firmador;

    public function __construct()
    {
        $this->partes     = new ParteModelo();
        $this->categorias = new CategoriaModelo();
        $this->imagenes   = new ManejadorImagenes();
        $this->firmador   = new FirmadorRegistros(FabricaCriptografica::firma(), new FirmaModelo());
    }

    public function accionIndex(): void
    {
        $this->exigirPermiso('inventario');
        $f = [
            'q'            => $this->get('q', 80),
            'marca'        => $this->get('marca', 50),
            'modelo'       => $this->get('modelo', 50),
            'anio'         => Sanitizador::entero($_GET['anio'] ?? 0),
            'categoria_id' => Sanitizador::entero($_GET['categoria_id'] ?? 0),
            'estado'       => Sanitizador::esBinario($_GET['estado'] ?? '') ? (string) $_GET['estado'] : '',
        ];
        $total   = $this->partes->contar($f);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina  = min($paginas, max(1, Sanitizador::entero($_GET['p'] ?? 1, 1)));
        $this->render('partes/index', [
            'partes' => $this->partes->buscar($f, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'f' => $f, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas,
            'categorias' => $this->categorias->listar(), 'marcas' => $this->partes->marcas(),
        ]);
    }

    public function accionVer(): void
    {
        $this->exigirPermiso('inventario');
        $p = $this->partes->obtener(Sanitizador::entero($_GET['id'] ?? 0)) ?? throw new HttpException('Parte no encontrada.', 404);
        $this->render('partes/ver', ['p' => $p]);
    }

    public function accionCrear(): void
    {
        $this->exigirPermiso('inventario', 'crear');
        $this->formulario(null);
    }

    public function accionEditar(): void
    {
        $this->exigirPermiso('inventario', 'editar');
        $this->formulario(Sanitizador::entero($_GET['id'] ?? 0));
    }

    private function formulario(?int $id): void
    {
        $p = ['nombre' => '', 'descripcion' => '', 'categoria_id' => 0, 'marca' => '', 'modelo' => '',
              'anio' => (int) date('Y'), 'precio' => '', 'cantidad' => 1, 'imagen' => null, 'miniatura' => null];
        if ($id !== null) {
            $p = $this->partes->obtener($id) ?? throw new HttpException('Parte no encontrada.', 404);
        }
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $datos = array_merge($p, $this->leerFormulario());
            $errores = $this->validar($datos);
            $subida = ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if (!$errores) {
                $nuevaImg = null;
                $db = Database::obtener();
                $db->iniciarTransaccion();
                try {
                    if ($subida) {
                        $nuevaImg = $this->imagenes->guardar($_FILES['imagen']);
                        $datos['imagen']    = $nuevaImg['imagen'];
                        $datos['miniatura'] = $nuevaImg['miniatura'];
                    }
                    if ($id === null) {
                        $nuevoId = $this->partes->crear($datos, Auth::staff()['id']);
                        $this->firmador->firmar('parte', $nuevoId, 'crear', $this->datosFirma($datos));
                    } else {
                        $this->partes->actualizar($id, $datos);
                        $this->firmador->firmar('parte', $id, 'editar', $this->datosFirma($datos));
                    }
                    $db->confirmar();
                    if ($id !== null && $nuevaImg !== null) {
                        $this->imagenes->eliminar($p['imagen']);   // reemplaza la anterior
                    }
                    $this->flash('exito', $id === null ? 'Parte registrada y firmada digitalmente.' : 'Parte actualizada y firmada digitalmente.');
                    $this->redirigir('parte/index');
                } catch (InvalidArgumentException | FirmaException $e) {
                    $db->revertir();
                    $this->imagenes->eliminar($nuevaImg['imagen'] ?? null);
                    $errores[] = $e->getMessage();
                } catch (Throwable $e) {
                    $db->revertir();
                    $this->imagenes->eliminar($nuevaImg['imagen'] ?? null);
                    ErrorHandler::log($e);
                    $errores[] = 'No se pudo guardar la parte. Intenta nuevamente.';
                }
            }
            $p = array_merge($p, $this->leerFormulario());
        }
        $this->render('partes/form', ['p' => $p, 'id' => $id, 'errores' => $errores,
            'categorias' => $this->categorias->listar(true)]);
    }

    public function accionEstado(): void
    {
        $this->exigirPermiso('inventario', 'editar');
        $this->exigirPost();
        $id = Sanitizador::entero($_POST['id'] ?? 0);
        $p  = $this->partes->obtener($id) ?? throw new HttpException('Parte no encontrada.', 404);
        $nuevo = (int) $p['activo'] === 1 ? 0 : 1;
        $db = Database::obtener();
        $db->iniciarTransaccion();
        try {
            $this->partes->cambiarEstado($id, $nuevo);
            $this->firmador->firmar('parte', $id, $nuevo ? 'habilitar' : 'deshabilitar', ['activo' => $nuevo]);
            $db->confirmar();
            $this->flash('exito', $nuevo ? 'Parte habilitada.' : 'Parte deshabilitada.');
        } catch (FirmaException $e) {
            $db->revertir();
            $this->flash('error', $e->getMessage());
        }
        $this->redirigir('parte/index');
    }

    public function accionEliminar(): void
    {
        $this->exigirPermiso('inventario', 'eliminar');
        $this->exigirPost();
        $id = Sanitizador::entero($_POST['id'] ?? 0);
        $p  = $this->partes->obtener($id) ?? throw new HttpException('Parte no encontrada.', 404);
        if ($this->partes->tieneVentas($id)) {
            $this->flash('error', 'La parte tiene ventas registradas; deshabilítala en lugar de eliminarla.');
            $this->redirigir('parte/index');
        }
        $db = Database::obtener();
        $db->iniciarTransaccion();
        try {
            $this->partes->eliminar($id);
            $this->firmador->firmar('parte', $id, 'eliminar', ['nombre' => $p['nombre']]);
            $db->confirmar();
            $this->imagenes->eliminar($p['imagen']);
            $this->flash('exito', 'Parte eliminada.');
        } catch (FirmaException $e) {
            $db->revertir();
            $this->flash('error', $e->getMessage());
        }
        $this->redirigir('parte/index');
    }

    private function leerFormulario(): array
    {
        return [
            'nombre'       => $this->post('nombre', 100),
            'descripcion'  => $this->post('descripcion', 2000),
            'categoria_id' => Sanitizador::entero($_POST['categoria_id'] ?? 0),
            'marca'        => $this->post('marca', 50),
            'modelo'       => $this->post('modelo', 50),
            'anio'         => Sanitizador::entero($_POST['anio'] ?? 0),
            'precio'       => Sanitizador::decimal($_POST['precio'] ?? 0),
            'cantidad'     => Sanitizador::entero($_POST['cantidad'] ?? -1, -1),
        ];
    }

    private function validar(array $d): array
    {
        $e = [];
        if (!Sanitizador::esNombre($d['nombre'], 3, 100)) { $e[] = 'Nombre de la parte no válido (3–100 caracteres).'; }
        if (!Sanitizador::esNombre($d['marca'], 2, 50))   { $e[] = 'Marca no válida.'; }
        if (!Sanitizador::esNombre($d['modelo'], 1, 50))  { $e[] = 'Modelo no válido.'; }
        if (!Sanitizador::esAnio($d['anio']))             { $e[] = 'Año no válido.'; }
        if ($d['precio'] <= 0 || $d['precio'] > 999999.99) { $e[] = 'El precio debe ser mayor que 0.'; }
        if ($d['cantidad'] < 0 || $d['cantidad'] > 100000) { $e[] = 'La cantidad debe estar entre 0 y 100000.'; }
        $c = $this->categorias->obtener($d['categoria_id']);
        if ($c === null || !(int) $c['activo'])           { $e[] = 'Selecciona una categoría válida.'; }
        return $e;
    }

    private function datosFirma(array $d): array
    {
        return array_intersect_key($d, array_flip(['nombre', 'categoria_id', 'marca', 'modelo', 'anio', 'precio', 'cantidad']));
    }
}
