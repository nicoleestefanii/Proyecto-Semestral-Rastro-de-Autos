<?php
final class UsuarioModelo extends Modelo
{
    private const BASE = 'SELECT u.*, r.nombre AS rol_nombre FROM usuarios u JOIN roles r ON r.id = u.rol_id';

    public function buscarPorLogin(string $usuario): ?array
    {
        return $this->db->fila(self::BASE . ' WHERE u.usuario = ?', [$usuario]);
    }

    public function obtener(int $id): ?array
    {
        return $this->db->fila(self::BASE . ' WHERE u.id = ?', [$id]);
    }

    public function listar(string $q = ''): array
    {
        if ($q === '') {
            return $this->db->consultar(self::BASE . ' ORDER BY u.apellido, u.nombre');
        }
        $like = '%' . $q . '%';
        return $this->db->consultar(
            self::BASE . ' WHERE u.nombre LIKE ? OR u.apellido LIKE ? OR u.usuario LIKE ? OR u.email LIKE ?
             ORDER BY u.apellido, u.nombre', [$like, $like, $like, $like]);
    }

    public function existe(string $usuario, string $email, ?int $excluirId = null): ?string
    {
        $f = $this->db->fila('SELECT id, usuario FROM usuarios WHERE (usuario = ? OR email = ?) AND id <> ?',
            [$usuario, $email, $excluirId ?? 0]);
        if ($f === null) {
            return null;
        }
        return $f['usuario'] === $usuario ? 'El nombre de usuario ya existe.' : 'El correo ya está registrado.';
    }

    public function crear(array $d, string $hash): int
    {
        $this->db->ejecutar(
            'INSERT INTO usuarios (nombre, apellido, usuario, email, password_hash, rol_id, activo)
             VALUES (?, ?, ?, ?, ?, ?, 1)',
            [$d['nombre'], $d['apellido'], $d['usuario'], $d['email'], $hash, $d['rol_id']]);
        return $this->db->ultimoId();
    }

    public function actualizar(int $id, array $d): void
    {
        $this->db->ejecutar(
            'UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, email = ?, rol_id = ? WHERE id = ?',
            [$d['nombre'], $d['apellido'], $d['usuario'], $d['email'], $d['rol_id'], $id]);
    }

    public function cambiarEstado(int $id, int $activo): void
    {
        $this->db->ejecutar('UPDATE usuarios SET activo = ? WHERE id = ?', [$activo, $id]);
    }

    public function cambiarPassword(int $id, string $hash): void
    {
        $this->db->ejecutar(
            'UPDATE usuarios SET password_hash = ?, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?',
            [$hash, $id]);
    }

    public function registrarFallo(int $id, int $maxIntentos, int $minutosBloqueo): void
    {
        $this->db->ejecutar(
            'UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1,
                    bloqueado_hasta = IF(intentos_fallidos + 1 >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), bloqueado_hasta)
             WHERE id = ?', [$maxIntentos, $minutosBloqueo, $id]);
    }

    public function reiniciarFallos(int $id): void
    {
        $this->db->ejecutar('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?', [$id]);
    }

    public function contarAdministradoresActivos(): int
    {
        return (int) $this->db->valor(
            "SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id = u.rol_id
             WHERE u.activo = 1 AND r.nombre = 'Administrador'");
    }
}
