"""Prueba de extremo a extremo contra php -S con BD SQLite (ver tests/sqlite_soporte.php)."""
import http.cookiejar, os, re, subprocess, sys, tempfile, time, urllib.error, urllib.parse, urllib.request, uuid, sqlite3, shutil

BASE = 'http://127.0.0.1:8099'
RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
tmp = tempfile.mkdtemp()
dbf = os.path.join(tmp, 'e2e.sqlite')
local = os.path.join(RAIZ, 'config', 'config.local.php')
respaldo = local + '.e2e.bak'
if os.path.exists(respaldo):
    sys.exit('Existe %s de una corrida anterior interrumpida: restáurelo (renómbrelo a config.local.php) antes de continuar.' % respaldo)
tenia_local = os.path.exists(local)
if tenia_local:
    shutil.move(local, respaldo)          # la configuración real se protege y se restaura al final

def restaurar():
    # Idempotente: se llama desde finally y desde atexit; no debe borrar la configuración ya restaurada.
    if tenia_local:
        if os.path.exists(respaldo):
            if os.path.exists(local):
                os.remove(local)
            shutil.move(respaldo, local)
    elif os.path.exists(local):
        os.remove(local)
import atexit; atexit.register(restaurar)
for d in ('keys', 'up', 'min', 'fac', 'log'):
    os.makedirs(os.path.join(tmp, d))
open(local, 'w').write(f"""<?php return ['app'=>['url_base'=>'','debug'=>false],
 'rutas'=>['llaves'=>'{tmp}/keys','uploads'=>'{tmp}/up','miniaturas'=>'{tmp}/min','facturas'=>'{tmp}/fac','logs'=>'{tmp}/log'],
 'certificado'=>['crt'=>'{tmp}/cert.crt','llave'=>'{tmp}/cert.key','clave'=>'clave-e2e']];""")
HAY_VENDOR = os.path.exists(os.path.join(RAIZ, 'vendor', 'autoload.php'))
env = dict(os.environ, RASTRO_TEST_DB=dbf)
subprocess.run(['php', os.path.join(RAIZ, 'tests/preparar.php'), dbf], check=True, env=env, stdout=subprocess.DEVNULL)
srv = subprocess.Popen(['php', '-d', f'auto_prepend_file={RAIZ}/tests/prepend.php', '-S', '127.0.0.1:8099', '-t', RAIZ],
                       env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
time.sleep(1.5)
ok = fallos = 0

def t(nombre, cond):
    global ok, fallos
    if cond: ok += 1
    else:
        fallos += 1; print('FALLO:', nombre)

class Cli:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def _do(self, req):
        try:
            r = self.op.open(req); return r.status, r.read().decode('utf8', 'replace'), r
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode('utf8', 'replace'), e
    def get(self, ruta): return self._do(urllib.request.Request(BASE + '/index.php?r=' + ruta))
    def token(self, html):
        m = re.search(r'name="_csrf" value="([0-9a-f]+)"', html); return m.group(1) if m else ''
    def post(self, ruta, datos, pagina_token=None, csrf=True):
        if csrf:
            _, h, _ = self.get(pagina_token or ruta); datos = dict(datos, _csrf=self.token(h))
        return self._do(urllib.request.Request(BASE + '/index.php?r=' + ruta, urllib.parse.urlencode(datos).encode()))
    def post_file(self, ruta, datos, archivo, pagina_token):
        _, h, _ = self.get(pagina_token); datos = dict(datos, _csrf=self.token(h))
        b = uuid.uuid4().hex; cuerpo = b''
        for k, v in datos.items():
            cuerpo += f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
        nombre, contenido, mime = archivo
        cuerpo += f'--{b}\r\nContent-Disposition: form-data; name="imagen"; filename="{nombre}"\r\nContent-Type: {mime}\r\n\r\n'.encode() + contenido + b'\r\n'
        cuerpo += f'--{b}--\r\n'.encode()
        req = urllib.request.Request(BASE + '/index.php?r=' + ruta, cuerpo, {'Content-Type': f'multipart/form-data; boundary={b}'})
        return self._do(req)

try:
    # ---------- público ----------
    pub = Cli()
    s, h, r = pub.get('tienda/index')
    t('home publica', s == 200 and 'Partes de autos usados' in h and 'Bondades y valor estratégico' in h)
    t('cabecera CSP', 'default-src' in (r.headers.get('Content-Security-Policy') or '') and r.headers.get('X-Content-Type-Options') == 'nosniff')
    s, h, _ = pub.get('x/y');           t('ruta inexistente 404', s == 404)
    s, h, _ = pub.get('../etc/passwd'); t('ruta maliciosa 404', s == 404)
    s, h, _ = pub.get('panel/index');   t('panel sin login -> login', 'Acceso del personal' in h)
    s, h, _ = pub.get('carrito/ver');   t('carrito sin login -> login', 'Ingresar para comprar' in h)

    # ---------- login staff ----------
    op = Cli()
    s, h, _ = op.post('auth/login', {'usuario': 'operador', 'clave': 'mala'})
    t('login invalido mensaje generico', 'Usuario o contraseña incorrectos' in h)
    s, h, _ = op.post('auth/login', {'usuario': 'noexiste', 'clave': 'mala'})
    t('usuario inexistente mismo mensaje', 'Usuario o contraseña incorrectos' in h)
    s, h, _ = op.post('auth/login', {'usuario': 'operador', 'clave': 'x'}, csrf=False)
    t('login sin CSRF rechazado', 'Token de seguridad' in h or 'inválido' in h)
    s, h, _ = op.post('auth/login', {'usuario': 'operador', 'clave': 'Operador#2026'})
    t('login operador ok', 'Menú principal' in h and 'Inventario' in h)
    t('operador no ve Usuarios ni Roles', 'usuario%2Findex' not in h and 'rol%2Findex' not in h and 'auditoria%2Findex' not in h and 'parte%2Findex' in h)
    s, h, _ = op.get('usuario/index');  t('operador sin acceso a usuarios (403)', s == 403)
    s, h, _ = op.get('rol/index');      t('operador sin acceso a roles (403)', s == 403)
    s, h, _ = op.get('perfil/password'); t('operador puede cambiar password', s == 200 and 'Cambiar contraseña' in h)

    # ---------- inventario ----------
    from PIL import Image
    import io
    buf = io.BytesIO(); Image.new('RGB', (900, 700), (30, 90, 160)).save(buf, 'JPEG')
    datos = {'nombre': 'Puerta delantera', 'descripcion': 'Lado <b>izq</b>', 'categoria_id': '1', 'marca': 'Toyota',
             'modelo': 'Corolla', 'anio': '2015', 'precio': '120.00', 'cantidad': '4'}
    s, h, _ = op.post_file('parte/crear', datos, ('p.jpg', buf.getvalue(), 'image/jpeg'), 'parte/crear')
    t('crear parte con imagen y firma', 'firmada digitalmente' in h and 'Puerta delantera' in h)
    t('miniatura guardada', len(os.listdir(f'{tmp}/min')) == 1 and len(os.listdir(f'{tmp}/up')) == 1)
    s, h, _ = op.post_file('parte/crear', dict(datos, nombre='Falso'), ('x.jpg', b'<?php echo 1;', 'image/jpeg'), 'parte/crear')
    t('rechaza archivo que no es imagen', 'Solo se aceptan imágenes' in h)
    s, h, _ = op.post('parte/crear', dict(datos, nombre='Mala', precio='-5', anio='1800'), 'parte/crear')
    t('valida precio y año', 'precio debe ser mayor' in h and 'Año no válido' in h)
    s, h, _ = op.post('parte/crear', dict(datos, nombre='Retrovisor', marca='Honda', modelo='Civic', anio='2012', precio='35.50', cantidad='2'), 'parte/crear')
    t('crear parte sin imagen', 'registrada' in h)
    s, h, _ = op.get('parte/index&q=retro'); t('busqueda por nombre', 'Retrovisor' in h and 'Puerta delantera' not in h)
    s, h, _ = op.get('parte/index&marca=Toyota&modelo=Corol&anio=2015'); t('busqueda por tipo de coche', 'Puerta delantera' in h and 'Retrovisor' not in h)
    s, h, _ = op.get("parte/index&q=%27%20OR%201%3D1%20--"); t('SQLi inocuo', s == 200 and 'Sin resultados' in h)
    s, h, _ = op.get('parte/ver&id=1'); t('detalle parte', 'Puerta delantera' in h and '&lt;b&gt;' not in h or 'izq' in h)
    s, h, _ = op.post('parte/estado', {'id': 2}, 'parte/index'); t('deshabilitar parte', 'deshabilitada' in h)
    s, h, _ = op.post('parte/estado', {'id': 2}, 'parte/index'); t('habilitar parte', 'habilitada' in h)

    # ---------- admin ----------
    ad = Cli()
    s, h, _ = ad.post('auth/login', {'usuario': 'admin', 'clave': 'Admin#2026'})
    t('login admin ve Usuarios y Roles', 'usuario%2Findex' in h and 'rol%2Findex' in h and 'auditoria%2Findex' in h)
    s, h, _ = ad.get('usuario/index'); t('lista usuarios', 'operador' in h)
    s, h, _ = ad.get('usuario/index&q=oper'); t('buscar usuario', 'operador' in h and 'admin@x.com' not in h)
    s, h, _ = ad.post('usuario/crear', {'nombre': 'Luis', 'apellido': 'Mora', 'usuario': 'lmora', 'email': 'l@x.com', 'rol_id': 2, 'clave': 'Luis#2026x'}, 'usuario/crear')
    t('crear usuario con llaves', 'Usuario creado' in h and 'lmora' in h)
    s, h, _ = ad.post('usuario/crear', {'nombre': 'Luis', 'apellido': 'Mora', 'usuario': 'lmora', 'email': 'l2@x.com', 'rol_id': 2, 'clave': 'Luis#2026x'}, 'usuario/crear')
    t('usuario duplicado rechazado', 'ya existe' in h)
    s, h, _ = ad.post('usuario/crear', {'nombre': 'A', 'apellido': 'B', 'usuario': 'zz', 'email': 'bad', 'rol_id': 9, 'clave': 'abc'}, 'usuario/crear')
    t('validaciones de usuario', 'Correo electrónico no válido' in h and 'contraseña debe tener' in h)
    s, h, _ = ad.post('usuario/estado', {'id': 3}, 'usuario/index'); t('deshabilitar usuario', 'deshabilitado' in h)
    lm = Cli(); s, h, _ = lm.post('auth/login', {'usuario': 'lmora', 'clave': 'Luis#2026x'}); t('usuario deshabilitado no entra', 'deshabilitado' in h)
    s, h, _ = ad.post('usuario/estado', {'id': 1}, 'usuario/index'); t('no se deshabilita a si mismo', 'propio usuario' in h)
    s, h, _ = ad.post('usuario/estado', {'id': 3}, 'usuario/index'); t('rehabilitar usuario', 'habilitado' in h)
    s, h, _ = ad.get('rol/index'); t('lista roles', 'Administrador' in h and 'Operador' in h)
    s, h, _ = ad.post('rol/crear', {'nombre': 'Consulta', 'descripcion': 'Solo lectura', 'perm[inventario][ver]': '1', 'perm[reportes][ver]': '1'}, 'rol/crear')
    t('crear rol con permisos', 'Rol guardado' in h and 'Consulta' in h)
    s, h, _ = ad.post('categoria/crear', {'nombre': 'Interior', 'seccion': 'Bodega D', 'descripcion': 'Asientos'}, 'categoria/crear'); t('crear categoria', 'Categoría guardada' in h)
    s, h, _ = ad.post('categoria/eliminar', {'id': 1}, 'categoria/index'); t('no elimina categoria con partes', 'deshabilítala' in h)
    s, h, _ = ad.get('auditoria/index'); t('auditoria: firmas validas', h.count('Válida') >= 3 and 'No válida' not in h)
    # manipulación de una firma
    c = sqlite3.connect(dbf); c.execute("UPDATE firmas_registro SET carga = REPLACE(carga,'120','1')"); c.commit(); c.close()
    s, h, _ = ad.get('auditoria/index'); t('auditoria detecta alteración', 'No válida' in h)

    # ---------- cambio de contraseña mantiene la firma ----------
    s, h, _ = op.post('perfil/password', {'actual': 'Operador#2026', 'nueva': 'Operador#2027', 'confirmar': 'Operador#2027'}, 'perfil/password')
    t('cambio de contraseña', 'Contraseña actualizada' in h)
    op2 = Cli(); s, h, _ = op2.post('auth/login', {'usuario': 'operador', 'clave': 'Operador#2027'}); t('login con clave nueva', 'Menú principal' in h)
    s, h, _ = op2.post_file('parte/crear', dict(datos, nombre='Capó', precio='200', cantidad='1'), ('p.jpg', buf.getvalue(), 'image/jpeg'), 'parte/crear')
    t('firma tras cambio de clave (llave re-cifrada)', 'firmada digitalmente' in h)

    # ---------- tienda ----------
    cl = Cli()
    s, h, _ = cl.post('tienda/registro', {'nombre': 'Cliente Uno', 'email': 'c1@x.com', 'telefono': '6000-0000', 'clave': 'Cliente#2026'}, 'tienda/registro')
    t('registro de comprador', 'Cuenta creada' in h)
    s, h, _ = cl.get('tienda/catalogo'); t('catalogo con miniaturas', 'uploads/miniaturas/' in h and 'Puerta delantera' in h)
    s, h, _ = cl.get('tienda/catalogo&categoria_id=1'); t('catalogo por categoria', 'Puerta delantera' in h)
    s, h, _ = cl.get('tienda/detalle&id=1'); t('detalle: costo y existencias', 'B/. 120.00' in h and 'Unidades existentes' in h and '4' in h)
    s, h, _ = cl.post('carrito/agregar', {'id': 1, 'cantidad': 2}, 'tienda/detalle&id=1'); t('agregar al carrito', 'Agregado al carrito' in h and 'B/. 240.00' in h)
    t('ITBMS 7% en carrito', 'B/. 16.80' in h and 'B/. 256.80' in h)
    s, h, _ = cl.post('carrito/agregar', {'id': 1, 'cantidad': 50}, 'tienda/detalle&id=1'); t('limita a existencias', 'existencias disponibles' in h)
    s, h, _ = cl.post('carrito/actualizar', {'cantidad[1]': 3}, 'carrito/ver'); t('actualizar cantidad', 'B/. 360.00' in h)
    s, h, _ = cl.post('compra/confirmar', {}, 'carrito/ver')
    t('compra registrada', 'Compra registrada' in h and 'B/. 385.20' in h)
    if HAY_VENDOR:
        t('factura generada sin avisos (certificado automático)', 'factura PDF no pudo generarse' not in h)
    else:
        t('factura: aviso si TCPDF no está', 'factura PDF no pudo generarse' in h)
    st = sqlite3.connect(dbf).execute('SELECT cantidad FROM partes WHERE id=1').fetchone()[0]
    t('inventario reducido (4 -> 1)', st == 1)
    s, h, _ = cl.post('carrito/agregar', {'id': 1, 'cantidad': 1}, 'tienda/detalle&id=1')
    s, h, _ = cl.post('compra/confirmar', {}, 'carrito/ver'); t('segunda compra agota existencias', 'Compra registrada' in h)
    s, h, _ = cl.get('tienda/detalle&id=1'); t('parte agotada', 'Agotada' in h)
    s, h, _ = cl.get('compra/mis'); t('mis compras', h.count('compra%2Ffactura') >= 2)
    if HAY_VENDOR:
        s, h, r = cl.get('compra/factura&id=1')
        t('factura PDF/A firmada digitalmente', s == 200 and h.startswith('%PDF') and '/ByteRange' in h and 'pdfaid:part' in h and 'adbe.pkcs7.detached' in h)
    otro = Cli(); otro.post('tienda/registro', {'nombre': 'Otro Cliente', 'email': 'c2@x.com', 'telefono': '', 'clave': 'Cliente#2027'}, 'tienda/registro')
    s, h, _ = otro.get('compra/factura&id=1'); t('no ve facturas ajenas (404)', s == 404)
    s, h, _ = cl.post('tienda/logout', {}, 'tienda/index'); t('logout cliente', 'Ingresar' in h)
    bad = Cli()
    for _ in range(5): bad.post('tienda/login', {'email': 'c1@x.com', 'clave': 'mala'}, 'tienda/login')
    s, h, _ = bad.post('tienda/login', {'email': 'c1@x.com', 'clave': 'Cliente#2026'}, 'tienda/login'); t('bloqueo de login de comprador', 'Demasiados intentos' in h)

    # ---------- reportes ----------
    s, h, _ = ad.get('reporte/index'); t('estadísticas: mes, categoría, más vendidas', 'Ventas por mes' in h and 'Puerta delantera' in h and 'B/. 480.00' in h)
    if HAY_VENDOR:
        s, h, r = ad.get('reporte/inventario'); t('excel de inventario (.xlsx)', s == 200 and h.startswith('PK') and 'spreadsheetml' in r.headers.get('Content-Type', ''))
        s, h, r = ad.get('reporte/inventario&categoria_id=1'); t('excel de inventario filtrado por categoría', s == 200 and h.startswith('PK'))
        s, h, r = ad.get('reporte/ventas&anio=' + time.strftime('%Y')); t('excel de estadísticas de ventas', s == 200 and h.startswith('PK'))
    else:
        s, h, _ = ad.get('reporte/inventario'); t('excel sin PhpSpreadsheet: error claro', s == 500 and 'composer install' in h)
    s, h, _ = ad.post('auth/logout', {}, 'panel/index'); t('logout staff', 'Acceso del personal' in h)
    log = open(f'{tmp}/log/app.log').read() if os.path.exists(f'{tmp}/log/app.log') else ''
    t('errores registrados en log, no en pantalla', 'FirmaException' in log or 'HttpException' in log)
finally:
    srv.terminate(); restaurar(); shutil.rmtree(tmp, ignore_errors=True)
print(f'\nE2E OK: {ok}, fallidas: {fallos}')
sys.exit(1 if fallos else 0)
