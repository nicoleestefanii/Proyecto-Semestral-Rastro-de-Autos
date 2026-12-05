<?php
/**
 * Gestión de llaves RSA por usuario.
 *  - La llave PÚBLICA se guarda en la BD.
 *  - La llave PRIVADA se guarda cifrada (PKCS#8, AES-256-CBC) en storage/keys,
 *    protegida con la contraseña del usuario. Ni la BD ni el administrador
 *    pueden usarla sin esa contraseña.
 */
final class GestorLlaves
{
    public function __construct(private readonly LlaveModelo $llaves) {}

    /** Opciones OpenSSL; añade la ruta de openssl.cnf si se encuentra (útil en Windows/WAMP). */
    private static function opciones(array $extra = []): array
    {
        return EntornoOpenssl::opciones($extra);
    }

    /** Genera un par nuevo, desactiva el anterior y devuelve el id de la llave. */
    public function generarPar(int $usuarioId, string $passphrase): int
    {
        $res = openssl_pkey_new(self::opciones([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]));
        if ($res === false) {
            throw new RuntimeException('No se pudo generar el par de llaves RSA.');
        }
        $ok = openssl_pkey_export($res, $privCifrada, $passphrase, self::opciones([
            'encrypt_key'        => true,
            'encrypt_key_cipher' => OPENSSL_CIPHER_AES_256_CBC,
        ]));
        if (!$ok) {
            throw new RuntimeException('No se pudo proteger la llave privada.');
        }
        $publica = openssl_pkey_get_details($res)['key'];

        $dir = Config::obtener('rutas.llaves');
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            throw new RuntimeException('No existe la carpeta de llaves.');
        }
        $archivo = 'u' . $usuarioId . '_' . bin2hex(random_bytes(8)) . '.pem';
        if (file_put_contents($dir . '/' . $archivo, $privCifrada, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo guardar la llave privada.');
        }
        @chmod($dir . '/' . $archivo, 0600);

        return $this->llaves->registrar($usuarioId, $publica, $archivo);
    }

    /** Devuelve el PEM privado descifrado o null si la contraseña no abre la llave. */
    public function desbloquear(array $llave, string $passphrase): ?string
    {
        $ruta = Config::obtener('rutas.llaves') . '/' . basename($llave['archivo_privada']);
        $pem  = is_file($ruta) ? file_get_contents($ruta) : false;
        if ($pem === false) {
            return null;
        }
        $recurso = @openssl_pkey_get_private($pem, $passphrase);
        if ($recurso === false) {
            return null;
        }
        openssl_pkey_export($recurso, $claro, null, self::opciones());   // sin passphrase: solo vive en sesión
        return $claro ?: null;
    }

    /** Cambio de contraseña: re-cifra la misma llave con la nueva passphrase. */
    public function recifrar(array $llave, string $vieja, string $nueva): bool
    {
        $claro = $this->desbloquear($llave, $vieja);
        if ($claro === null) {
            return false;
        }
        $recurso = openssl_pkey_get_private($claro);
        if (!openssl_pkey_export($recurso, $nuevaPem, $nueva, self::opciones([
            'encrypt_key' => true, 'encrypt_key_cipher' => OPENSSL_CIPHER_AES_256_CBC,
        ]))) {
            return false;
        }
        $ruta = Config::obtener('rutas.llaves') . '/' . basename($llave['archivo_privada']);
        return file_put_contents($ruta, $nuevaPem, LOCK_EX) !== false;
    }
}