<div class="tarjeta">
    <h1><?= $rol['id'] ? 'Editar rol' : 'Nuevo rol' ?></h1>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($bloqueado): ?><div class="alerta info">El rol Administrador conserva siempre el control total.</div><?php endif; ?>
    <form method="post"><?= csrf() ?>
        <div class="cols">
            <div><label for="nombre">Nombre del rol</label><input type="text" id="nombre" name="nombre" value="<?= e($rol['nombre']) ?>" maxlength="50" required></div>
            <div><label for="descripcion">Descripción</label><input type="text" id="descripcion" name="descripcion" value="<?= e($rol['descripcion']) ?>" maxlength="200"></div>
        </div>
        <h2>Alcance por módulo</h2>
        <div class="contenedor-tabla"><table class="datos">
            <tr><th>Módulo</th><th>Ver</th><th>Crear</th><th>Editar</th><th>Eliminar</th></tr>
            <?php foreach ($modulos as $m): ?>
            <tr><td><?= e($m['nombre']) ?></td>
                <?php foreach (RolModelo::ACCIONES as $a): ?>
                <td><input type="checkbox" name="perm[<?= e($m['clave']) ?>][<?= e($a) ?>]" value="1"
                    <?= checked(!empty($permisos[$m['clave']][$a])) ?> <?= $bloqueado ? 'disabled' : '' ?> aria-label="<?= e($a . ' ' . $m['nombre']) ?>"></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </table></div>
        <p><button class="btn" type="submit">Guardar</button> <a class="btn gris" href="<?= e(ruta('rol/index')) ?>">Cancelar</a></p>
    </form>
</div>
