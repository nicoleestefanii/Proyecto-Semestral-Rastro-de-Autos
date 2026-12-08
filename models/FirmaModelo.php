<?php
final class FirmaModelo extends Modelo
{
    public function registrar(int $usuarioId, ?int $llaveId, string $algoritmo, string $entidad, int $entidadId,
                              string $accion, string $carga, string $firma): int
    {
        $this->db->ejecutar(
            'INSERT INTO firmas_registro (usuario_id, llave_id, algoritmo, entidad, entidad_id, accion, carga, firma)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$usuarioId, $llaveId, $algoritmo, $entidad, $entidadId, $accion, $carga, $firma]);
        return $this->db->ultimoId();
    }

    public function listar(int $limite = 100): array
    {
        return $this->db->consultar(
            'SELECT f.*, u.usuario, l.llave_publica FROM firmas_registro f
               JOIN usuarios u ON u.id = f.usuario_id LEFT JOIN llaves_usuario l ON l.id = f.llave_id
              ORDER BY f.id DESC LIMIT ' . (int) $limite);
    }
}
