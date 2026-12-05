<div class="tarjeta ancho-640">
    <h1><?= $id ? 'Editar categoría' : 'Nueva categoría' ?></h1>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post"><?= csrf() ?>
        <label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" value="<?= e($c['nombre']) ?>" maxlength="60" required>
        <label for="seccion">Sección / ubicación en el rastro</label><input type="text" id="seccion" name="seccion" value="<?= e($c['seccion']) ?>" maxlength="80">
        <label for="descripcion">Descripción</label><input type="text" id="descripcion" name="descripcion" value="<?= e($c['descripcion']) ?>" maxlength="200">
        <p><button class="btn" type="submit">Guardar</button> <a class="btn gris" href="<?= e(ruta('categoria/index')) ?>">Cancelar</a></p>
    </form>
</div>
