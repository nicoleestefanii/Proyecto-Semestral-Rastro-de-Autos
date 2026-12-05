<?php
/**
 * Firma digitalmente las acciones críticas del inventario con la llave
 * privada del usuario autenticado (no repudio). Depende del contrato
 * ServicioCriptografico, no de RSA directamente.
 */
final class FirmadorRegistros
{
    public function __construct(
        private readonly ServicioCriptografico $servicio,
        private readonly FirmaModelo $firmas,
    ) {}

    public function firmar(string $entidad, int $entidadId, string $accion, array $datos): void
    {
        $staff = Auth::staff();
        if ($staff === null) {
            throw new FirmaException('No hay un usuario autenticado para firmar.');
        }
        $llavePem = Auth::llavePrivada();
        if ($this->servicio->algoritmo() === 'RSA-SHA256' && $llavePem === null) {
            throw new FirmaException('Tu llave de firma no está desbloqueada. Cierra sesión e ingresa de nuevo con tu contraseña.');
        }

        ksort($datos);
        $carga = json_encode([
            'entidad'    => $entidad,
            'id'         => $entidadId,
            'accion'     => $accion,
            'usuario_id' => $staff['id'],
            'fecha'      => date('c'),
            'datos'      => $datos,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $firma = $this->servicio->transformar($carga, ['llave_privada' => $llavePem]);

        $this->firmas->registrar($staff['id'], $staff['llave_id'] ?? 0 ?: null, $this->servicio->algoritmo(),
            $entidad, $entidadId, $accion, $carga, $firma);
    }

    /** Verifica una fila de firmas_registro contra la llave pública guardada. */
    public static function verificar(array $fila): bool
    {
        $servicio = FabricaCriptografica::paraAlgoritmo($fila['algoritmo']);
        return $servicio->verificar($fila['carga'], $fila['firma'], ['llave_publica' => $fila['llave_publica'] ?? '']);
    }
}
