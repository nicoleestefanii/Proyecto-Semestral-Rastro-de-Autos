<?php
final class LlaveModelo extends Modelo
{
    public function registrar(int $usuarioId, string $publica, string $archivo): int
    {
        $this->db->ejecutar('UPDATE llaves_usuario SET activa = 0 WHERE usuario_id = ?', [$usuarioId]);
        $this->db->ejecutar(
            'INSERT INTO llaves_usuario (usuario_id, llave_publica, archivo_privada, activa) VALUES (?, ?, ?, 1)',
            [$usuarioId, $publica, $archivo]);
        return $this->db->ultimoId();
    }

    public function activaDe(int $usuarioId): ?array
    {
        return $this->db->fila('SELECT * FROM llaves_usuario WHERE usuario_id = ? AND activa = 1', [$usuarioId]);
    }

    public function obtener(int $id): ?array
    {
        return $this->db->fila('SELECT * FROM llaves_usuario WHERE id = ?', [$id]);
    }
}
