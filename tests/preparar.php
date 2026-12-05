<?php
// Uso: php tests/preparar.php /ruta/db.sqlite  -> crea BD, usuarios admin/operador con llaves
$base = dirname(__DIR__);
require_once $base . '/core/Config.php';
Config::cargar(require $base . '/config/config.php');
require_once $base . '/core/Autoloader.php';
Autoloader::registrar($base);
require $base . '/core/helpers.php';
require_once __DIR__ . '/sqlite_soporte.php';
@unlink($argv[1]);
$pdo = sqlite_abrir($argv[1]);
sqlite_esquema($pdo);
Database::inyectar($pdo);
$u = new UsuarioModelo(); $g = new GestorLlaves(new LlaveModelo()); $h = FabricaCriptografica::hashContrasena();
foreach ([['admin', 1, 'Admin#2026'], ['operador', 2, 'Operador#2026']] as [$n, $rol, $clave]) {
    $id = $u->crear(['nombre' => ucfirst($n), 'apellido' => 'Prueba', 'usuario' => $n, 'email' => "$n@x.com", 'rol_id' => $rol], $h->transformar($clave));
    $g->generarPar($id, $clave);
}
echo "BD lista\n";
