<h1>Categorías / secciones</h1>
<?php if (puede('categorias', 'crear')): ?><p><a class="btn verde" href="<?= e(ruta('categoria/crear')) ?>">Nueva categoría</a></p><?php endif; ?>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Categoría</th><th>Sección (ubicación)</th><th>Descripción</th><th class="num">Partes</th><th>Activa</th><th>Acciones</th></tr>
    <?php foreach ($categorias as $c): ?>
    <tr><td><?= e($c['nombre']) ?></td><td><?= e($c['seccion']) ?></td><td><?= e($c['descripcion']) ?></td>
        <td class="num"><?= (int) $c['total_partes'] ?></td>
        <td><span class="etiqueta <?= (int) $c['activo'] ? 'activo' : 'inactivo' ?>"><?= (int) $c['activo'] ?></span></td>
        <td class="acciones">
            <?php if (puede('categorias', 'editar')): ?>
            <a class="btn chico" href="<?= e(ruta('categoria/editar', ['id' => $c['id']])) ?>">Editar</a>
            <form method="post" action="<?= e(ruta('categoria/estado')) ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="btn chico gris" type="submit"><?= (int) $c['activo'] ? 'Deshabilitar' : 'Habilitar' ?></button></form>
            <?php endif; if (puede('categorias', 'eliminar')): ?>
            <form method="post" action="<?= e(ruta('categoria/eliminar')) ?>" data-confirm="¿Eliminar la categoría? Esta acción no se puede deshacer."><?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn chico gris" type="submit">Eliminar</button></form>
            <?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
</table></div>
