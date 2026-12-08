<?php
final class CategoriaModelo extends Modelo
{
    public function listar(bool $soloActivas = false): array
    {
        return $this->db->consultar(
            'SELECT c.*, (SELECT COUNT(*) FROM partes p WHERE p.categoria_id = c.id) AS total_partes
               FROM categorias c' . ($soloActivas ? ' WHERE c.activo = 1' : '') . ' ORDER BY c.nombre');
    }

    /** Categorías activas con al menos una parte (las que se muestran en la tienda). */
    public function conPartes(): array
    {
        return array_values(array_filter($this->listar(true), static fn(array $c) => (int) $c['total_partes'] > 0));
    }

    public function obtener(int $id): ?array
    {
        return $this->db->fila('SELECT * FROM categorias WHERE id = ?', [$id]);
    }

    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        return (bool) $this->db->valor('SELECT COUNT(*) FROM categorias WHERE nombre = ? AND id <> ?', [$nombre, $excluirId ?? 0]);
    }

    public function crear(array $d): int
    {
        $this->db->ejecutar('INSERT INTO categorias (nombre, seccion, descripcion) VALUES (?, ?, ?)',
            [$d['nombre'], $d['seccion'], $d['descripcion']]);
        return $this->db->ultimoId();
    }

    public function actualizar(int $id, array $d): void
    {
        $this->db->ejecutar('UPDATE categorias SET nombre = ?, seccion = ?, descripcion = ? WHERE id = ?',
            [$d['nombre'], $d['seccion'], $d['descripcion'], $id]);
    }

    public function cambiarEstado(int $id, int $activo): void
    {
        $this->db->ejecutar('UPDATE categorias SET activo = ? WHERE id = ?', [$activo, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->ejecutar('DELETE FROM categorias WHERE id = ?', [$id]);
    }

    public function totalPartes(int $id): int
    {
        return (int) $this->db->valor('SELECT COUNT(*) FROM partes WHERE categoria_id = ?', [$id]);
    }
}
