<div class="tarjeta centrado">
    <h1>Acceso del personal</h1>
    <?php if ($error): ?><div class="alerta error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf() ?>
        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario" value="<?= e($usuario) ?>" maxlength="30" required autofocus>
        <label for="clave">Contraseña</label>
        <input type="password" id="clave" name="clave" maxlength="72" required>
        <p><button class="btn" type="submit">Ingresar</button></p>
    </form>
</div>
