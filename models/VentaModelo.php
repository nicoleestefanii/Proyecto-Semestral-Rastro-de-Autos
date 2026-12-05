<?php
final class VentaModelo extends Modelo
{
    /**
     * Registra la venta y descuenta el inventario en una sola transacción.
     * Los precios y existencias se leen de la BD con bloqueo de fila.
     * @param array<int,int> $items parte_id => cantidad
     * @throws DomainException si no hay existencias suficientes
     */
    public function registrar(int $clienteId, array $items, float $tasaItbms): int
    {
        if ($items === []) {
            throw new DomainException('El carrito está vacío.');
        }
        $this->db->iniciarTransaccion();
        try {
            $lineas   = [];
            $subtotal = 0.0;
            ksort($items);   // orden fijo para evitar bloqueos cruzados
            foreach ($items as $parteId => $cant) {
                $p = $this->db->fila('SELECT id, nombre, precio, cantidad, activo FROM partes WHERE id = ? FOR UPDATE', [$parteId]);
                if ($p === null || !(int) $p['activo']) {
                    throw new DomainException('Una de las partes ya no está disponible.');
                }
                if ((int) $p['cantidad'] < $cant) {
                    throw new DomainException("No hay existencias suficientes de «{$p['nombre']}» (disponibles: {$p['cantidad']}).");
                }
                $linea = round((float) $p['precio'] * $cant, 2);
                $subtotal += $linea;
                $lineas[] = [$p, $cant, $linea];
            }
            $subtotal = round($subtotal, 2);
            $itbms    = round($subtotal * $tasaItbms, 2);
            $total    = round($subtotal + $itbms, 2);

            $this->db->ejecutar('INSERT INTO ventas (cliente_id, subtotal, itbms, total) VALUES (?, ?, ?, ?)',
                [$clienteId, $subtotal, $itbms, $total]);
            $ventaId = $this->db->ultimoId();

            foreach ($lineas as [$p, $cant, $linea]) {
                $this->db->ejecutar(
                    'INSERT INTO venta_detalle (venta_id, parte_id, nombre_parte, cantidad, precio_unitario, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)', [$ventaId, $p['id'], $p['nombre'], $cant, $p['precio'], $linea]);
                // Reducción del inventario (existencia)
                $n = $this->db->ejecutar('UPDATE partes SET cantidad = cantidad - ? WHERE id = ? AND cantidad >= ?',
                    [$cant, $p['id'], $cant]);
                if ($n !== 1) {
                    throw new DomainException('No se pudo reservar el inventario. Intenta de nuevo.');
                }
            }
            $this->db->confirmar();
            return $ventaId;
        } catch (Throwable $e) {
            $this->db->revertir();
            throw $e;
        }
    }

    public function obtener(int $id, ?int $clienteId = null): ?array
    {
        $sql = 'SELECT v.*, c.nombre AS cliente, c.email AS cliente_email, c.telefono AS cliente_telefono
                  FROM ventas v JOIN clientes c ON c.id = v.cliente_id WHERE v.id = ?';
        $params = [$id];
        if ($clienteId !== null) {
            $sql .= ' AND v.cliente_id = ?';
            $params[] = $clienteId;
        }
        $v = $this->db->fila($sql, $params);
        if ($v !== null) {
            $v['detalle'] = $this->db->consultar('SELECT * FROM venta_detalle WHERE venta_id = ? ORDER BY id', [$id]);
        }
        return $v;
    }

    public function deCliente(int $clienteId): array
    {
        return $this->db->consultar('SELECT * FROM ventas WHERE cliente_id = ? ORDER BY fecha DESC', [$clienteId]);
    }

    public function guardarFactura(int $id, string $archivo, string $sha256): void
    {
        $this->db->ejecutar('UPDATE ventas SET factura_pdf = ?, factura_sha256 = ? WHERE id = ?', [$archivo, $sha256, $id]);
    }

    // ------------------------- reportes -------------------------

    public function inventarioActual(?int $categoriaId): array
    {
        $sql = 'SELECT p.id, p.nombre, c.nombre AS categoria, c.seccion, p.marca, p.modelo, p.anio,
                       p.precio, p.cantidad, (p.precio * p.cantidad) AS valor, p.activo, p.creado_en
                  FROM partes p JOIN categorias c ON c.id = p.categoria_id';
        $params = [];
        if ($categoriaId) {
            $sql .= ' WHERE p.categoria_id = ?';
            $params[] = $categoriaId;
        }
        return $this->db->consultar($sql . ' ORDER BY c.nombre, p.nombre', $params);
    }

    public function aniosConVentas(): array
    {
        return array_map('intval', array_column(
            $this->db->consultar('SELECT DISTINCT YEAR(fecha) AS a FROM ventas ORDER BY a DESC'), 'a'));
    }

    public function ventasPorMes(int $anio): array
    {
        return $this->db->consultar(
            "SELECT DATE_FORMAT(v.fecha, '%Y-%m') AS mes, COUNT(*) AS ventas,
                    SUM(v.subtotal) AS subtotal, SUM(v.itbms) AS itbms, SUM(v.total) AS total,
                    (SELECT COALESCE(SUM(d.cantidad), 0) FROM venta_detalle d JOIN ventas v2 ON v2.id = d.venta_id
                      WHERE DATE_FORMAT(v2.fecha, '%Y-%m') = DATE_FORMAT(v.fecha, '%Y-%m')) AS unidades
               FROM ventas v WHERE YEAR(v.fecha) = ? GROUP BY mes ORDER BY mes", [$anio]);
    }

    public function totalPorCategoria(int $anio): array
    {
        return $this->db->consultar(
            'SELECT c.nombre AS categoria, SUM(d.cantidad) AS unidades, SUM(d.subtotal) AS total
               FROM venta_detalle d
               JOIN ventas v     ON v.id = d.venta_id
               JOIN partes p     ON p.id = d.parte_id
               JOIN categorias c ON c.id = p.categoria_id
              WHERE YEAR(v.fecha) = ?
              GROUP BY c.id, c.nombre ORDER BY total DESC', [$anio]);
    }

    public function masVendidas(int $anio, int $limite = 10): array
    {
        return $this->db->consultar(
            'SELECT d.parte_id, d.nombre_parte, c.nombre AS categoria, SUM(d.cantidad) AS unidades, SUM(d.subtotal) AS total
               FROM venta_detalle d
               JOIN ventas v     ON v.id = d.venta_id
               JOIN partes p     ON p.id = d.parte_id
               JOIN categorias c ON c.id = p.categoria_id
              WHERE YEAR(v.fecha) = ?
              GROUP BY d.parte_id, d.nombre_parte, c.nombre
              ORDER BY unidades DESC, total DESC LIMIT ' . (int) $limite, [$anio]);
    }
}
