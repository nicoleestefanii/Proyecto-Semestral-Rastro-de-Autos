<div class="tarjeta ancho-760">
    <h1><?= $id ? 'Editar parte' : 'Nueva parte' ?></h1>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data"><?= csrf() ?>
        <div class="cols">
            <div><label for="nombre">Parte</label><input type="text" id="nombre" name="nombre" value="<?= e($p['nombre']) ?>" maxlength="100" required></div>
            <div><label for="categoria_id">Categoría / sección</label><select id="categoria_id" name="categoria_id" required>
                <option value="">Seleccione…</option>
                <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>" <?= selected((int) $p['categoria_id'] === (int) $c['id']) ?>><?= e($c['nombre'] . ($c['seccion'] ? ' — ' . $c['seccion'] : '')) ?></option><?php endforeach; ?></select></div>
            <div><label for="marca">Marca del auto</label><input type="text" id="marca" name="marca" value="<?= e($p['marca']) ?>" maxlength="50" required></div>
            <div><label for="modelo">Modelo</label><input type="text" id="modelo" name="modelo" value="<?= e($p['modelo']) ?>" maxlength="50" required></div>
            <div><label for="anio">Año</label><input type="number" id="anio" name="anio" value="<?= (int) $p['anio'] ?>" min="1950" max="2100" required></div>
            <div><label for="precio">Precio (B/.)</label><input type="number" id="precio" name="precio" value="<?= e($p['precio']) ?>" min="0.01" step="0.01" required></div>
            <div><label for="cantidad">Existencia</label><input type="number" id="cantidad" name="cantidad" value="<?= (int) $p['cantidad'] ?>" min="0" required></div>
        </div>
        <label for="descripcion">Descripción</label><textarea id="descripcion" name="descripcion" rows="4" maxlength="2000"><?= e($p['descripcion']) ?></textarea>
        <label for="imagen">Imagen (JPG o PNG, máx. 2 MB). Se genera la miniatura automáticamente.</label>
        <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png">
        <?php if (!empty($p['miniatura'])): ?><p>Imagen actual: <img class="miniatura" src="<?= e(asset('uploads/miniaturas/' . $p['miniatura'])) ?>" alt="Imagen actual"></p><?php endif; ?>
        <p class="ayuda">Al guardar, el registro se firma digitalmente con tu llave privada.</p>
        <p><button class="btn" type="submit">Guardar</button> <a class="btn gris" href="<?= e(ruta('parte/index')) ?>">Cancelar</a></p>
    </form>
</div>
