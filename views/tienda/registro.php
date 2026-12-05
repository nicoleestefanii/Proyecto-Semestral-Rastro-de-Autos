<div class="tarjeta centrado">
    <h1>Crear cuenta de comprador</h1>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf() ?>
        <label for="nombre">Nombre completo</label><input type="text" id="nombre" name="nombre" value="<?= e($d['nombre']) ?>" maxlength="100" required>
        <label for="email">Correo electrónico</label><input type="email" id="email" name="email" value="<?= e($d['email']) ?>" maxlength="120" required>
        <label for="telefono">Teléfono (opcional)</label><input type="text" id="telefono" name="telefono" value="<?= e($d['telefono']) ?>" maxlength="20">
        <label for="clave">Contraseña</label><input type="password" id="clave" name="clave" maxlength="72" required>
        <p class="ayuda"><?= e(Sanitizador::mensajePassword()) ?></p>
        <p><button class="btn" type="submit">Crear cuenta</button></p>
    </form>
</div>
