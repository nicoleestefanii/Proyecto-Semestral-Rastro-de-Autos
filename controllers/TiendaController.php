<?php
/** Página pública: catálogo, detalle y acceso de compradores. */
final class TiendaController extends Controller
{
    private const POR_PAGINA = 12;
    private const MAX_FALLOS = 5;

    public function accionIndex(): void
    {
        $partes = new ParteModelo();
        $this->render('tienda/index', [
            'categorias' => array_filter((new CategoriaModelo())->listar(true), static fn($c) => (int) $c['total_partes'] > 0),
            'recientes'  => $partes->buscar(['solo_publicas' => true], 8, 0),
        ], 'tienda');
    }

    public function accionCatalogo(): void
    {
        $partes = new ParteModelo();
        $f = [
            'solo_publicas' => true,
            'q'            => $this->get('q', 80),
            'marca'        => $this->get('marca', 50),
            'categoria_id' => Sanitizador::entero($_GET['categoria_id'] ?? 0),
        ];
        $categoria = $f['categoria_id'] ? (new CategoriaModelo())->obtener($f['categoria_id']) : null;
        $total   = $partes->contar($f);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina  = min($paginas, max(1, Sanitizador::entero($_GET['p'] ?? 1, 1)));
        $this->render('tienda/catalogo', [
            'partes' => $partes->buscar($f, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA),
            'f' => $f, 'categoria' => $categoria, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas,
            'categorias' => array_filter((new CategoriaModelo())->listar(true), static fn($c) => (int) $c['total_partes'] > 0),
            'marcas' => $partes->marcas(),
        ], 'tienda');
    }

    public function accionDetalle(): void
    {
        $p = (new ParteModelo())->obtener(Sanitizador::entero($_GET['id'] ?? 0));
        if ($p === null || !(int) $p['activo']) {
            throw new HttpException('La parte solicitada no está disponible.', 404);
        }
        $this->render('tienda/detalle', ['p' => $p], 'tienda');
    }

    public function accionLogin(): void
    {
        if (Auth::cliente() !== null) {
            $this->redirigir('tienda/index');
        }
        $error = null;
        $email = '';
        if ($this->esPost()) {
            $this->exigirPost();
            $email = Sanitizador::email($_POST['email'] ?? '');
            $clave = (string) ($_POST['clave'] ?? '');
            $bloqueo = (int) ($_SESSION['cli_bloqueo'] ?? 0);
            if ($bloqueo > time()) {
                $error = 'Demasiados intentos. Espera unos minutos.';
            } else {
                $clientes = new ClienteModelo();
                $hash = FabricaCriptografica::hashContrasena();
                $c = Sanitizador::esEmail($email) ? $clientes->buscarPorEmail($email) : null;
                if ($c === null) {
                    $hash->transformar($clave);
                }
                if ($c !== null && (int) $c['activo'] && $hash->verificar($clave, $c['password_hash'])) {
                    unset($_SESSION['cli_fallos'], $_SESSION['cli_bloqueo']);
                    Auth::entrarCliente($c);
                    $this->redirigir(!empty($_SESSION['carrito']) ? 'carrito/ver' : 'tienda/index');
                }
                $_SESSION['cli_fallos'] = (int) ($_SESSION['cli_fallos'] ?? 0) + 1;
                if ($_SESSION['cli_fallos'] >= self::MAX_FALLOS) {
                    $_SESSION['cli_bloqueo'] = time() + 300;
                    $_SESSION['cli_fallos'] = 0;
                }
                $error = 'Correo o contraseña incorrectos.';
            }
        }
        $this->render('tienda/login', ['error' => $error, 'email' => $email], 'tienda');
    }

    public function accionRegistro(): void
    {
        if (Auth::cliente() !== null) {
            $this->redirigir('tienda/index');
        }
        $d = ['nombre' => '', 'email' => '', 'telefono' => ''];
        $errores = [];
        if ($this->esPost()) {
            $this->exigirPost();
            $d = ['nombre' => $this->post('nombre', 100), 'email' => Sanitizador::email($_POST['email'] ?? ''),
                  'telefono' => $this->post('telefono', 20)];
            $clave = (string) ($_POST['clave'] ?? '');
            $clientes = new ClienteModelo();
            if (!Sanitizador::esNombre($d['nombre'], 3, 100)) { $errores[] = 'Nombre no válido.'; }
            if (!Sanitizador::esEmail($d['email']))           { $errores[] = 'Correo electrónico no válido.'; }
            if (!Sanitizador::esTelefono($d['telefono']))     { $errores[] = 'Teléfono no válido.'; }
            if (!Sanitizador::esPasswordSegura($clave))       { $errores[] = Sanitizador::mensajePassword(); }
            if (!$errores && $clientes->buscarPorEmail($d['email']) !== null) {
                $errores[] = 'Ese correo ya está registrado.';
            }
            if (!$errores) {
                $id = $clientes->crear($d['nombre'], $d['email'], $d['telefono'], FabricaCriptografica::hashContrasena()->transformar($clave));
                Auth::entrarCliente($clientes->obtener($id));
                $this->flash('exito', 'Cuenta creada. ¡Bienvenido!');
                $this->redirigir('tienda/index');
            }
        }
        $this->render('tienda/registro', ['d' => $d, 'errores' => $errores], 'tienda');
    }

    public function accionLogout(): void
    {
        $this->exigirPost();
        Auth::salirCliente();
        $this->redirigir('tienda/index');
    }
}
