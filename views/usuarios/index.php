<h1>Usuarios</h1>
<div class="tarjeta">
    <form method="get" class="filtros"><input type="hidden" name="r" value="usuario/index">
        <div><label for="q">Buscar (nombre, usuario o correo)</label><input type="text" id="q" name="q" value="<?= e($q) ?>" maxlength="60"></div>
        <div><button class="btn" type="submit">Buscar</button>
        <?php if (puede('usuarios', 'crear')): ?><a class="btn verde" href="<?= e(ruta('usuario/crear')) ?>">Nuevo usuario</a><?php endif; ?></div>
    </form>
</div>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Nombre</th><th>Usuario</th><th>Correo</th><th>Rol</th><th>Activo</th><th>Acciones</th></tr>
    <?php foreach ($usuarios as $u): ?>
    <tr>
        <td><?= e($u['nombre'] . ' ' . $u['apellido']) ?></td><td><?= e($u['usuario']) ?></td>
        <td><?= e($u['email']) ?></td><td><?= e($u['rol_nombre']) ?></td>
        <td><span class="etiqueta <?= (int) $u['activo'] ? 'activo' : 'inactivo' ?>"><?= (int) $u['activo'] ?></span></td>
        <td class="acciones">
            <?php if (puede('usuarios', 'editar')): ?>
            <a class="btn chico" href="<?= e(ruta('usuario/editar', ['id' => $u['id']])) ?>">Editar</a>
            <a class="btn chico gris" href="<?= e(ruta('usuario/restablecer', ['id' => $u['id']])) ?>">Restablecer clave</a>
            <form method="post" action="<?= e(ruta('usuario/estado')) ?>" data-confirm="¿Cambiar el estado de este usuario?"><?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn chico <?= (int) $u['activo'] ? 'gris' : 'verde' ?>" type="submit"><?= (int) $u['activo'] ? 'Deshabilitar' : 'Habilitar' ?></button></form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$usuarios): ?><tr><td colspan="6">Sin resultados.</td></tr><?php endif; ?>
</table></div>
