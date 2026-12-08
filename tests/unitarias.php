<?php
// php tests/unitarias.php  -> pruebas de Sanitizador, criptografía, imágenes y ventas (SQLite)
$base = dirname(__DIR__);
require_once $base . '/core/Config.php';
$cfg = require $base . '/config/config.php';
$tmp = sys_get_temp_dir() . '/rastro_ut_' . getmypid();
foreach (['keys', 'up', 'min'] as $d) { mkdir("$tmp/$d", 0777, true); }
$cfg['rutas']['llaves'] = "$tmp/keys"; $cfg['rutas']['uploads'] = "$tmp/up"; $cfg['rutas']['miniaturas'] = "$tmp/min";
Config::cargar($cfg);
require_once $base . '/core/Autoloader.php';
Autoloader::registrar($base);
require $base . '/core/helpers.php';
require_once __DIR__ . '/sqlite_soporte.php';

$ok = 0; $fallos = 0;
function t(string $n, bool $c): void { global $ok, $fallos; if ($c) { $ok++; } else { $fallos++; echo "FALLO: $n\n"; } }

// ---- Sanitizador ----
t('texto quita etiquetas', Sanitizador::texto('  <b>Hola</b><script>x</script> ') === 'Holax');
t('entero invalido -> defecto', Sanitizador::entero('12abc', 7) === 7 && Sanitizador::entero('15') === 15);
t('decimal', Sanitizador::decimal('12.345') === 12.35 && Sanitizador::decimal('abc') === 0.0);
t('escapar XSS', Sanitizador::escapar('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
t('email', Sanitizador::esEmail('a@b.com') && !Sanitizador::esEmail('a@b') && !Sanitizador::esEmail("a@b.com\nBcc:x"));
t('usuario', Sanitizador::esUsuario('admin.1') && !Sanitizador::esUsuario("a b") && !Sanitizador::esUsuario("ab"));
t('password segura', Sanitizador::esPasswordSegura('Admin#2026') && !Sanitizador::esPasswordSegura('admin2026') && !Sanitizador::esPasswordSegura('Ab#1'));
t('anio', Sanitizador::esAnio(2015) && !Sanitizador::esAnio(1900));
t('nombre unicode', Sanitizador::esNombre('Árbol de levas') && !Sanitizador::esNombre('x;DROP TABLE'));

// ---- Criptografía por contrato ----
$hc = FabricaCriptografica::hashContrasena();
$h = $hc->transformar('Clave#12345');
t('hash verifica', $hc->verificar('Clave#12345', $h) && !$hc->verificar('otra', $h));
t('hash es contrato', $hc instanceof ServicioCriptografico);

$pdo = sqlite_abrir("$tmp/t.sqlite"); sqlite_esquema($pdo); Database::inyectar($pdo);
$u = new UsuarioModelo();
$uid = $u->crear(['nombre' => 'Ana', 'apellido' => 'Test', 'usuario' => 'ana', 'email' => 'a@x.com', 'rol_id' => 1], $h);
$g = new GestorLlaves(new LlaveModelo());
$llaveId = $g->generarPar($uid, 'Clave#12345');
$llave = (new LlaveModelo())->activaDe($uid);
t('llave activa', $llave && (int) $llave['id'] === $llaveId);
t('pem cifrado en disco', str_contains(file_get_contents("$tmp/keys/" . $llave['archivo_privada']), 'BEGIN ENCRYPTED PRIVATE KEY'));
t('BD sin llave privada', !str_contains($llave['llave_publica'], 'PRIVATE'));
$pem = $g->desbloquear($llave, 'Clave#12345');
t('desbloquea con passphrase correcta', $pem !== null && str_contains($pem, 'PRIVATE KEY'));
t('rechaza passphrase incorrecta', $g->desbloquear($llave, 'Mala#Clave1') === null);

$firma = FabricaCriptografica::firma();
t('firma es contrato RSA', $firma instanceof ServicioCriptografico && $firma->algoritmo() === 'RSA-SHA256');
$s = $firma->transformar('registro-1', ['llave_privada' => $pem]);
t('firma verifica', $firma->verificar('registro-1', $s, ['llave_publica' => $llave['llave_publica']]));
t('firma detecta alteracion', !$firma->verificar('registro-1X', $s, ['llave_publica' => $llave['llave_publica']]));
$hm = new FirmaHmac('secreto');
t('hmac verifica', $hm->verificar('x', $hm->transformar('x')) && !$hm->verificar('y', $hm->transformar('x')));
t('fabrica por algoritmo', FabricaCriptografica::paraAlgoritmo('HMAC-SHA256') instanceof FirmaHmac);

t('recifrar', $g->recifrar($llave, 'Clave#12345', 'Nueva#12345') && $g->desbloquear($llave, 'Nueva#12345') !== null && $g->desbloquear($llave, 'Clave#12345') === null);

// firma de registros + auditoría
session_start();
Auth::entrarStaff($u->obtener($uid), [], $g->desbloquear($llave, 'Nueva#12345'), $llaveId);
$fr = new FirmadorRegistros($firma, new FirmaModelo());
$fr->firmar('parte', 5, 'crear', ['nombre' => 'Puerta', 'precio' => 10.5]);
$filas = (new FirmaModelo())->listar();
t('firma registrada y valida', count($filas) === 1 && FirmadorRegistros::verificar($filas[0]));
$pdo->exec("UPDATE firmas_registro SET carga = REPLACE(carga, '10.5', '1.5')");
$filas = (new FirmaModelo())->listar();
t('auditoria detecta manipulacion', !FirmadorRegistros::verificar($filas[0]));

// respaldo HMAC: firma sin llave (llave_id NULL) debe registrarse y verse en la auditoría
Auth::entrarStaff($u->obtener($uid), [], null, null);
(new FirmadorRegistros(new FirmaHmac('secreto-prueba'), new FirmaModelo()))->firmar('parte', 6, 'crear', ['nombre' => 'Faro']);
$hmacFilas = array_values(array_filter((new FirmaModelo())->listar(), static fn($f) => $f['algoritmo'] === 'HMAC-SHA256'));
t('firma HMAC sin llave registrada y listada', count($hmacFilas) === 1 && $hmacFilas[0]['llave_id'] === null);

// ---- Imágenes ----
$im = imagecreatetruecolor(800, 600); imagefill($im, 0, 0, imagecolorallocate($im, 30, 90, 160)); imagejpeg($im, "$tmp/o.jpg");
$r = (new ManejadorImagenes())->procesar("$tmp/o.jpg");
[$w] = getimagesize("$tmp/min/" . $r['miniatura']);
t('miniatura <= 220px', $w <= 220 && is_file("$tmp/up/" . $r['imagen']));
file_put_contents("$tmp/falso.jpg", "<?php echo 1;");
try { (new ManejadorImagenes())->procesar("$tmp/falso.jpg"); t('rechaza no-imagen', false); } catch (InvalidArgumentException) { t('rechaza no-imagen', true); }

// ---- Categorías / partes / ventas ----
$cat = new CategoriaModelo(); $pm = new ParteModelo(); $vm = new VentaModelo();
$p1 = $pm->crear(['nombre' => 'Puerta delantera', 'descripcion' => '', 'categoria_id' => 1, 'marca' => 'Toyota', 'modelo' => 'Corolla', 'anio' => 2015, 'precio' => 100.00, 'cantidad' => 5], $uid);
$p2 = $pm->crear(['nombre' => 'Retrovisor', 'descripcion' => '', 'categoria_id' => 1, 'marca' => 'Honda', 'modelo' => 'Civic', 'anio' => 2012, 'precio' => 35.50, 'cantidad' => 2], $uid);
t('buscar por nombre', count($pm->buscar(['q' => 'puerta'])) === 1);
t('buscar por marca/modelo/anio', count($pm->buscar(['marca' => 'Honda', 'modelo' => 'Civ', 'anio' => 2012])) === 1);
t('contar con filtros', $pm->contar(['categoria_id' => 1]) === 2);
$cli = new ClienteModelo(); $cid = $cli->crear('Cliente Uno', 'c@x.com', '', $h);
$vid = $vm->registrar($cid, [$p1 => 2, $p2 => 1], 0.07);
$v = $vm->obtener($vid);
t('subtotal/itbms/total', abs($v['subtotal'] - 235.50) < 0.001 && abs($v['itbms'] - 16.49) < 0.001 && abs($v['total'] - 251.99) < 0.001);
t('descuenta inventario', (int) $pm->obtener($p1)['cantidad'] === 3 && (int) $pm->obtener($p2)['cantidad'] === 1);
try { $vm->registrar($cid, [$p2 => 5], 0.07); t('rechaza sin existencias', false); } catch (DomainException) { t('rechaza sin existencias', true); }
t('rollback conserva inventario', (int) $pm->obtener($p2)['cantidad'] === 1 && count($vm->deCliente($cid)) === 1);
try { $vm->registrar($cid, [$p1 => 1, $p2 => 9], 0.07); } catch (DomainException) {}
t('rollback atomico (p1 intacto)', (int) $pm->obtener($p1)['cantidad'] === 3);
$anio = (int) date('Y');
t('ventas por mes', count($vm->ventasPorMes($anio)) === 1 && (int) $vm->ventasPorMes($anio)[0]['unidades'] === 3);
t('total por categoria', abs($vm->totalPorCategoria($anio)[0]['total'] - 235.50) < 0.001);
t('mas vendidas', $vm->masVendidas($anio)[0]['nombre_parte'] === 'Puerta delantera');
t('inventario filtrado', count($vm->inventarioActual(1)) === 2 && count($vm->inventarioActual(2)) === 0);
t('no elimina parte con ventas', $pm->tieneVentas($p1));
$u->registrarFallo($uid, 2, 15); $u->registrarFallo($uid, 2, 15);
t('bloqueo tras fallos', strtotime($u->obtener($uid)['bloqueado_hasta']) > time());

echo "\nPruebas OK: $ok, fallidas: $fallos\n";
exec('rm -rf ' . escapeshellarg($tmp));
exit($fallos ? 1 : 0);
