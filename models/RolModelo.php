<?php
final class RolModelo extends Modelo
{
    public const ACCIONES = ['ver', 'crear', 'editar', 'eliminar'];

    public function listar(bool $soloActivos = false): array
    {
        return $this->db->consultar('SELECT * FROM roles' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY nombre');
    }

    public function obtener(int $id): ?array
    {
        return $this->db->fila('SELECT * FROM roles WHERE id = ?', [$id]);
    }

    public function modulos(): array
    {
        return $this->db->consultar('SELECT * FROM modulos ORDER BY id');
    }

    /** @return array<string, array<string,bool>> clave de módulo => acciones */
    public function permisos(int $rolId): array
    {
        $filas = $this->db->consultar(
            'SELECT m.clave, rm.ver, rm.crear, rm.editar, rm.eliminar
               FROM rol_modulo rm JOIN modulos m ON m.id = rm.modulo_id WHERE rm.rol_id = ?', [$rolId]);
        $mapa = [];
        foreach ($filas as $f) {
            foreach (self::ACCIONES as $a) {
                $mapa[$f['clave']][$a] = (bool) $f[$a];
            }
        }
        return $mapa;
    }

    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        return (bool) $this->db->valor('SELECT COUNT(*) FROM roles WHERE nombre = ? AND id <> ?', [$nombre, $excluirId ?? 0]);
    }

    public function guardar(?int $id, string $nombre, string $descripcion, array $permisos): int
    {
        $this->db->iniciarTransaccion();
        try {
            if ($id === null) {
                $this->db->ejecutar('INSERT INTO roles (nombre, descripcion) VALUES (?, ?)', [$nombre, $descripcion]);
                $id = $this->db->ultimoId();
            } else {
                $this->db->ejecutar('UPDATE roles SET nombre = ?, descripcion = ? WHERE id = ?', [$nombre, $descripcion, $id]);
            }
            $this->db->ejecutar('DELETE FROM rol_modulo WHERE rol_id = ?', [$id]);
            foreach ($this->modulos() as $m) {
                $p = $permisos[$m['clave']] ?? [];
                $ver = !empty($p['ver']);
                $this->db->ejecutar(
                    'INSERT INTO rol_modulo (rol_id, modulo_id, ver, crear, editar, eliminar) VALUES (?, ?, ?, ?, ?, ?)',
                    [$id, $m['id'], (int) $ver,
                     (int) ($ver && !empty($p['crear'])),
                     (int) ($ver && !empty($p['editar'])),
                     (int) ($ver && !empty($p['eliminar']))]);
            }
            $this->db->confirmar();
        } catch (Throwable $e) {
            $this->db->revertir();
            throw $e;
        }
        return $id;
    }

    public function cambiarEstado(int $id, int $activo): void
    {
        $this->db->ejecutar('UPDATE roles SET activo = ? WHERE id = ?', [$activo, $id]);
    }

    public function usuariosActivosConRol(int $id): int
    {
        return (int) $this->db->valor('SELECT COUNT(*) FROM usuarios WHERE rol_id = ? AND activo = 1', [$id]);
    }
}
