<div class="tarjeta ancho-560">
    <h1>Restablecer contraseña</h1>
    <p>Usuario: <strong><?= e($u['usuario']) ?></strong></p>
    <div class="alerta info">Se generará un <strong>nuevo par de llaves</strong> de firma. La llave anterior queda inactiva y su parte pública se conserva para verificar firmas históricas.</div>
    <?php if ($errores): ?><div class="alerta error"><ul><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf() ?>
        <label for="clave">Contraseña nueva</label><input type="password" id="clave" name="clave" maxlength="72" required>
        <p class="ayuda"><?= e(Sanitizador::mensajePassword()) ?></p>
        <p><button class="btn" type="submit">Restablecer</button> <a class="btn gris" href="<?= e(ruta('usuario/index')) ?>">Cancelar</a></p>
    </form>
</div>
