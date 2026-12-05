<h1>Reportes y estadísticas</h1>
<?php if (!$excel): ?><div class="alerta info">Para exportar a Excel instala las dependencias: ejecuta <code>composer install</code> en la carpeta del proyecto.</div><?php endif; ?>
<div class="tarjeta">
    <h2>Inventario actual (Excel)</h2>
    <form method="get" action="<?= e(ruta()) ?>" class="filtros"><input type="hidden" name="r" value="reporte/inventario">
        <div><label for="categoria_id">Filtrar por categoría</label><select id="categoria_id" name="categoria_id"><option value="">Todas las categorías</option>
            <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
        <div><button class="btn verde" type="submit">Descargar Excel</button></div>
    </form>
</div>
<div class="tarjeta">
    <h2>Estadísticas de ventas</h2>
    <form method="get" class="filtros"><input type="hidden" name="r" value="reporte/index">
        <div><label for="anio">Año</label><select id="anio" name="anio"><?php foreach ($anios as $a): ?><option value="<?= (int) $a ?>" <?= selected($a === $anio) ?>><?= (int) $a ?></option><?php endforeach; ?></select></div>
        <div><button class="btn" type="submit">Ver</button>
            <a class="btn verde" href="<?= e(ruta('reporte/ventas', ['anio' => $anio])) ?>">Descargar Excel</a></div>
    </form>
</div>
<h2>Ventas por mes — <?= (int) $anio ?></h2>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Mes</th><th class="num">Ventas</th><th class="num">Unidades</th><th class="num">Subtotal</th><th class="num">ITBMS 7%</th><th class="num">Total</th></tr>
    <?php foreach ($porMes as $m): ?>
    <tr><td><?= e($m['mes']) ?></td><td class="num"><?= (int) $m['ventas'] ?></td><td class="num"><?= (int) $m['unidades'] ?></td>
        <td class="num"><?= e(dinero($m['subtotal'])) ?></td><td class="num"><?= e(dinero($m['itbms'])) ?></td><td class="num"><?= e(dinero($m['total'])) ?></td></tr>
    <?php endforeach; if (!$porMes): ?><tr><td colspan="6">Sin ventas en este año.</td></tr><?php endif; ?>
</table></div>
<h2>Total vendido por categoría</h2>
<?php $maxCat = max(array_map(static fn($r) => (float) $r['total'], $porCategoria) ?: [1]); ?>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Categoría</th><th class="num">Unidades</th><th class="num">Total (sin ITBMS)</th><th class="col-30">Proporción</th></tr>
    <?php foreach ($porCategoria as $c): ?>
    <tr><td><?= e($c['categoria']) ?></td><td class="num"><?= (int) $c['unidades'] ?></td><td class="num"><?= e(dinero($c['total'])) ?></td>
        <td><progress max="<?= e($maxCat) ?>" value="<?= e($c['total']) ?>"></progress></td></tr>
    <?php endforeach; if (!$porCategoria): ?><tr><td colspan="4">Sin datos.</td></tr><?php endif; ?>
</table></div>
<h2>Partes más vendidas</h2>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>#</th><th>Parte</th><th>Categoría</th><th class="num">Unidades</th><th class="num">Total (sin ITBMS)</th></tr>
    <?php foreach ($masVendidas as $i => $m): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($m['nombre_parte']) ?></td><td><?= e($m['categoria']) ?></td><td class="num"><?= (int) $m['unidades'] ?></td><td class="num"><?= e(dinero($m['total'])) ?></td></tr>
    <?php endforeach; if (!$masVendidas): ?><tr><td colspan="5">Sin datos.</td></tr><?php endif; ?>
</table></div>
