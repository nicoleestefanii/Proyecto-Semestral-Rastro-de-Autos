<?php
/**
 * Crea los usuarios iniciales (Administrador y Operador) con su hash de
 * contraseña y su par de llaves RSA protegido con esa contraseña.
 *
 * Uso:  php bin/instalar.php [clave_admin] [clave_operador]
 * Requiere haber importado database/rastro.sql antes.
 */
require __DIR__ . '/_arranque.php';

$claveAdmin = $argv[1] ?? 'Admin#2026';
$claveOper  = $argv[2] ?? 'Operador#2026';

foreach ([$claveAdmin, $claveOper] as $c) {
    if (!Sanitizador::esPasswordSegura($c)) {
        fwrite(STDERR, Sanitizador::mensajePassword() . PHP_EOL);
        exit(1);
    }
}

$usuarios = new UsuarioModelo();
$gestor   = new GestorLlaves(new LlaveModelo());
$hash     = FabricaCriptografica::hashContrasena();
$db       = Database::obtener();

$iniciales = [
    ['nombre' => 'Administrador', 'apellido' => 'Sistema', 'usuario' => 'admin',
     'email' => 'admin@rastro.local', 'rol_id' => 1, 'clave' => $claveAdmin],
    ['nombre' => 'Operador', 'apellido' => 'Inventario', 'usuario' => 'operador',
     'email' => 'operador@rastro.local', 'rol_id' => 2, 'clave' => $claveOper],
];

foreach ($iniciales as $u) {
    if ($usuarios->buscarPorLogin($u['usuario']) !== null) {
        echo "El usuario {$u['usuario']} ya existe; se omite.\n";
        continue;
    }
    $db->iniciarTransaccion();
    try {
        $id = $usuarios->crear($u, $hash->transformar($u['clave']));
        $gestor->generarPar($id, $u['clave']);
        $db->confirmar();
        echo "Usuario {$u['usuario']} creado (rol {$u['rol_id']}) con llaves RSA.\n";
    } catch (Throwable $e) {
        $db->revertir();
        fwrite(STDERR, 'Error con ' . $u['usuario'] . ': ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}
echo "Listo. Cambia las contraseñas desde el módulo «Cambiar contraseña».\n";
