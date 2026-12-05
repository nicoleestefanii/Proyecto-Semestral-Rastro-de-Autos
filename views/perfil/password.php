<div class="tarjeta ancho-520">
    <h1>Cambiar contraseña</h1>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf() ?>
        <label for="actual">Contraseña actual</label><input type="password" id="actual" name="actual" maxlength="72" required>
        <label for="nueva">Contraseña nueva</label><input type="password" id="nueva" name="nueva" maxlength="72" required>
        <p class="ayuda"><?= e(Sanitizador::mensajePassword()) ?></p>
        <label for="confirmar">Confirmar contraseña nueva</label><input type="password" id="confirmar" name="confirmar" maxlength="72" required>
        <p class="ayuda">Tu llave privada de firma se vuelve a proteger con la nueva contraseña.</p>
        <p><button class="btn" type="submit">Guardar</button></p>
    </form>
</div>
