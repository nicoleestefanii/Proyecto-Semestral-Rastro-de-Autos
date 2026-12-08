<?php
final class ParteModelo extends Modelo
{
    private const BASE = 'SELECT p.*, c.nombre AS categoria, c.seccion, c.activo AS categoria_activa, u.usuario AS creado_por_usuario
                            FROM partes p
                            JOIN categorias c ON c.id = p.categoria_id
                            JOIN usuarios u   ON u.id = p.creado_por';

    /**
     * Búsqueda del módulo de inventario (administración).
     * Filtros: q (nombre), marca, modelo, anio, categoria_id, estado ('', '1', '0').
     */
    public function buscar(array $f, int $limite = 15, int $desplazamiento = 0): array
    {
        [$where, $params] = $this->condiciones($f);
        return $this->db->consultar(
            self::BASE . $where . ' ORDER BY p.creado_en DESC, p.id DESC LIMIT ' . (int) $limite . ' OFFSET ' . (int) $desplazamiento,
            $params);
    }

    public function contar(array $f): int
    {
        [$where, $params] = $this->condiciones($f);
        return (int) $this->db->valor(
            'SELECT COUNT(*) FROM partes p JOIN categorias c ON c.id = p.categoria_id' . $where, $params);
    }

    private function condiciones(array $f): array
    {
        $w = [];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = '(p.nombre LIKE ? OR p.descripcion LIKE ?)';
            $p[] = '%' . $f['q'] . '%';
            $p[] = '%' . $f['q'] . '%';
        }
        // "tipo de coche": marca, modelo y año
        if (($f['marca'] ?? '') !== '')  { $w[] = 'p.marca = ?';  $p[] = $f['marca']; }
        if (($f['modelo'] ?? '') !== '') { $w[] = 'p.modelo LIKE ?'; $p[] = '%' . $f['modelo'] . '%'; }
        if (!empty($f['anio']))          { $w[] = 'p.anio = ?';   $p[] = (int) $f['anio']; }
        if (!empty($f['categoria_id']))  { $w[] = 'p.categoria_id = ?'; $p[] = (int) $f['categoria_id']; }
        if (($f['estado'] ?? '') !== '') { $w[] = 'p.activo = ?'; $p[] = (int) $f['estado']; }
        if (!empty($f['solo_publicas']))  { $w[] = 'p.activo = 1 AND c.activo = 1'; }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    public function obtener(int $id): ?array
    {
        return $this->db->fila(self::BASE . ' WHERE p.id = ?', [$id]);
    }

    public function marcas(): array
    {
        return array_column($this->db->consultar('SELECT DISTINCT marca FROM partes ORDER BY marca'), 'marca');
    }

    public function crear(array $d, int $usuarioId): int
    {
        $this->db->ejecutar(
            'INSERT INTO partes (nombre, descripcion, categoria_id, marca, modelo, anio, precio, cantidad, imagen, miniatura, creado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['nombre'], $d['descripcion'], $d['categoria_id'], $d['marca'], $d['modelo'], $d['anio'],
             $d['precio'], $d['cantidad'], $d['imagen'] ?? null, $d['miniatura'] ?? null, $usuarioId]);
        return $this->db->ultimoId();
    }

    public function actualizar(int $id, array $d): void
    {
        $this->db->ejecutar(
            'UPDATE partes SET nombre = ?, descripcion = ?, categoria_id = ?, marca = ?, modelo = ?, anio = ?,
                    precio = ?, cantidad = ?, imagen = ?, miniatura = ? WHERE id = ?',
            [$d['nombre'], $d['descripcion'], $d['categoria_id'], $d['marca'], $d['modelo'], $d['anio'],
             $d['precio'], $d['cantidad'], $d['imagen'], $d['miniatura'], $id]);
    }

    public function cambiarEstado(int $id, int $activo): void
    {
        $this->db->ejecutar('UPDATE partes SET activo = ? WHERE id = ?', [$activo, $id]);
    }

    public function tieneVentas(int $id): bool
    {
        return (bool) $this->db->valor('SELECT COUNT(*) FROM venta_detalle WHERE parte_id = ?', [$id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->ejecutar('DELETE FROM partes WHERE id = ?', [$id]);
    }

    /** Partes por IDs (carrito); precios siempre desde la BD. */
    public function porIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $filas  = $this->db->consultar('SELECT * FROM partes WHERE id IN (' . $marcas . ')', array_values($ids));
        return array_column($filas, null, 'id');
    }
}
