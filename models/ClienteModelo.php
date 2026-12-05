<?php
final class ClienteModelo extends Modelo
{
    public function buscarPorEmail(string $email): ?array
    {
        return $this->db->fila('SELECT * FROM clientes WHERE email = ?', [$email]);
    }

    public function obtener(int $id): ?array
    {
        return $this->db->fila('SELECT * FROM clientes WHERE id = ?', [$id]);
    }

    public function crear(string $nombre, string $email, string $telefono, string $hash): int
    {
        $this->db->ejecutar('INSERT INTO clientes (nombre, email, telefono, password_hash) VALUES (?, ?, ?, ?)',
            [$nombre, $email, $telefono !== '' ? $telefono : null, $hash]);
        return $this->db->ultimoId();
    }
}
