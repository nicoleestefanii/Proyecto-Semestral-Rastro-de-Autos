<div class="tarjeta ancho-680">
    <h1><?= $modo === 'crear' ? 'Nuevo usuario' : 'Editar usuario' ?></h1>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf() ?>
        <div class="cols">
            <div><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" value="<?= e($u['nombre']) ?>" maxlength="60" required></div>
            <div><label for="apellido">Apellido</label><input type="text" id="apellido" name="apellido" value="<?= e($u['apellido']) ?>" maxlength="60" required></div>
            <div><label for="usuario">Usuario</label><input type="text" id="usuario" name="usuario" value="<?= e($u['usuario']) ?>" maxlength="30" required></div>
            <div><label for="email">Correo</label><input type="email" id="email" name="email" value="<?= e($u['email']) ?>" maxlength="120" required></div>
            <div><label for="rol_id">Rol</label><select id="rol_id" name="rol_id" required>
                <option value="">Seleccione…</option>
                <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= selected((int) $u['rol_id'] === (int) $r['id']) ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
            </select></div>
            <?php if ($modo === 'crear'): ?>
            <div><label for="clave">Contraseña inicial</label><input type="password" id="clave" name="clave" maxlength="72" required></div>
            <?php endif; ?>
        </div>
        <?php if ($modo === 'crear'): ?><p class="ayuda"><?= e(Sanitizador::mensajePassword()) ?> Con esta contraseña se protege la llave privada de firma del usuario.</p><?php endif; ?>
        <p><button class="btn" type="submit">Guardar</button> <a class="btn gris" href="<?= e(ruta('usuario/index')) ?>">Cancelar</a></p>
    </form>
</div>
