<h1><?= $categoria ? e($categoria['nombre']) : 'Catálogo de partes' ?></h1>
<?php if ($categoria && $categoria['descripcion']): ?><p><?= e($categoria['descripcion']) ?></p><?php endif; ?>
<div class="tarjeta">
    <form method="get" class="filtros"><input type="hidden" name="r" value="tienda/catalogo">
        <div><label for="q">Buscar por nombre</label><input type="text" id="q" name="q" value="<?= e($f['q']) ?>" maxlength="80"></div>
        <div><label for="marca">Marca del auto</label><select id="marca" name="marca"><option value="">Todas</option>
            <?php foreach ($marcas as $m): ?><option value="<?= e($m) ?>" <?= selected($f['marca'] === $m) ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
        <div><label for="categoria_id">Categoría</label><select id="categoria_id" name="categoria_id"><option value="">Todas</option>
            <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>" <?= selected((int) $f['categoria_id'] === (int) $c['id']) ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
        <div><button class="btn" type="submit">Buscar</button></div>
    </form>
</div>
<p class="ayuda"><?= (int) $total ?> parte(s)</p>
<div class="rejilla">
    <?php foreach ($partes as $p): ?>
    <a class="parte" href="<?= e(ruta('tienda/detalle', ['id' => $p['id']])) ?>">
        <?php if ($p['miniatura']): ?><img src="<?= e(asset('uploads/miniaturas/' . $p['miniatura'])) ?>" alt="<?= e($p['nombre']) ?>"><?php else: ?><div class="sin-imagen">Sin imagen</div><?php endif; ?>
        <div class="cuerpo"><div class="nombre"><?= e($p['nombre']) ?></div>
            <small><?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?></small>
            <div class="precio"><?= e(dinero($p['precio'])) ?></div>
            <small><?= (int) $p['cantidad'] > 0 ? (int) $p['cantidad'] . ' en existencia' : 'Agotada' ?></small></div></a>
    <?php endforeach; if (!$partes): ?><p>No hay partes que coincidan con la búsqueda.</p><?php endif; ?>
</div>
<?= paginador($pagina, $paginas, 'tienda/catalogo', array_filter(array_diff_key($f, ['solo_publicas' => 1]), static fn($v) => $v !== '' && $v !== 0)) ?>
