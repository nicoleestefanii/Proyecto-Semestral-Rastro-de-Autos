<div class="tarjeta centrado">
    <h1>Ingresar para comprar</h1>
    <?php if ($error): ?><div class="alerta error"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf() ?>
        <label for="email">Correo electrónico</label><input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="120" required autofocus>
        <label for="clave">Contraseña</label><input type="password" id="clave" name="clave" maxlength="72" required>
        <p><button class="btn" type="submit">Ingresar</button> <a href="<?= e(ruta('tienda/registro')) ?>">Crear cuenta</a></p>
    </form>
</div>
