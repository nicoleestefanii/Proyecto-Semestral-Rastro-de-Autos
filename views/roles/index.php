<h1>Roles y permisos</h1>
<?php if (puede('roles', 'crear')): ?><p><a class="btn verde" href="<?= e(ruta('rol/crear')) ?>">Nuevo rol</a></p><?php endif; ?>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Rol</th><th>Descripción</th><th>Activo</th><th>Acciones</th></tr>
    <?php foreach ($roles as $r): ?>
    <tr><td><?= e($r['nombre']) ?></td><td><?= e($r['descripcion']) ?></td>
        <td><span class="etiqueta <?= (int) $r['activo'] ? 'activo' : 'inactivo' ?>"><?= (int) $r['activo'] ?></span></td>
        <td class="acciones"><?php if (puede('roles', 'editar')): ?>
            <a class="btn chico" href="<?= e(ruta('rol/editar', ['id' => $r['id']])) ?>">Editar permisos</a>
            <form method="post" action="<?= e(ruta('rol/estado')) ?>" data-confirm="¿Cambiar el estado de este rol?"><?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn chico gris" type="submit"><?= (int) $r['activo'] ? 'Deshabilitar' : 'Habilitar' ?></button></form>
        <?php endif; ?></td></tr>
    <?php endforeach; ?>
</table></div>
