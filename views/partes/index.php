<h1>Inventario de partes</h1>
<div class="tarjeta">
    <form method="get"><input type="hidden" name="r" value="parte/index">
        <div class="filtros">
            <div><label for="q">Nombre de la parte</label><input type="text" id="q" name="q" value="<?= e($f['q']) ?>" maxlength="80"></div>
            <div><label for="marca">Marca</label><select id="marca" name="marca"><option value="">Todas</option>
                <?php foreach ($marcas as $m): ?><option value="<?= e($m) ?>" <?= selected($f['marca'] === $m) ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
            <div><label for="modelo">Modelo</label><input type="text" id="modelo" name="modelo" value="<?= e($f['modelo']) ?>" maxlength="50"></div>
            <div><label for="anio">Año</label><input type="number" id="anio" name="anio" value="<?= $f['anio'] ? (int) $f['anio'] : '' ?>" min="1950" max="2100"></div>
            <div><label for="categoria_id">Categoría</label><select id="categoria_id" name="categoria_id"><option value="">Todas</option>
                <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>" <?= selected((int) $f['categoria_id'] === (int) $c['id']) ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
            <div><label for="estado">Estado</label><select id="estado" name="estado">
                <option value="">Todos</option><option value="1" <?= selected($f['estado'] === '1') ?>>Activas</option><option value="0" <?= selected($f['estado'] === '0') ?>>Deshabilitadas</option></select></div>
        </div>
        <p><button class="btn" type="submit">Buscar</button>
           <?php if (puede('inventario', 'crear')): ?><a class="btn verde" href="<?= e(ruta('parte/crear')) ?>">Nueva parte</a><?php endif; ?></p>
    </form>
</div>
<p class="ayuda"><?= (int) $total ?> resultado(s)</p>
<div class="contenedor-tabla"><table class="datos">
    <tr><th></th><th>Parte</th><th>Auto</th><th>Categoría</th><th class="num">Precio</th><th class="num">Existencia</th><th>Activa</th><th>Creada</th><th>Acciones</th></tr>
    <?php foreach ($partes as $p): ?>
    <tr>
        <td><?php if ($p['miniatura']): ?><img class="miniatura" src="<?= e(asset('uploads/miniaturas/' . $p['miniatura'])) ?>" alt=""><?php endif; ?></td>
        <td><a href="<?= e(ruta('parte/ver', ['id' => $p['id']])) ?>"><?= e($p['nombre']) ?></a></td>
        <td><?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?></td>
        <td><?= e($p['categoria']) ?></td>
        <td class="num"><?= e(dinero($p['precio'])) ?></td><td class="num"><?= (int) $p['cantidad'] ?></td>
        <td><span class="etiqueta <?= (int) $p['activo'] ? 'activo' : 'inactivo' ?>"><?= (int) $p['activo'] ?></span></td>
        <td><?= e(date('d/m/Y', strtotime($p['creado_en']))) ?></td>
        <td class="acciones">
            <?php if (puede('inventario', 'editar')): ?>
            <a class="btn chico" href="<?= e(ruta('parte/editar', ['id' => $p['id']])) ?>">Editar</a>
            <form method="post" action="<?= e(ruta('parte/estado')) ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="btn chico gris" type="submit"><?= (int) $p['activo'] ? 'Deshabilitar' : 'Habilitar' ?></button></form>
            <?php endif; if (puede('inventario', 'eliminar')): ?>
            <form method="post" action="<?= e(ruta('parte/eliminar')) ?>" data-confirm="¿Eliminar esta parte? Esta acción no se puede deshacer."><?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn chico gris" type="submit">Eliminar</button></form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$partes): ?><tr><td colspan="9">Sin resultados.</td></tr><?php endif; ?>
</table></div>
<?= paginador($pagina, $paginas, 'parte/index', array_filter($f, static fn($v) => $v !== '' && $v !== 0)) ?>
