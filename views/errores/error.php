<?php /** @var int $codigo @var string $mensaje @var string $detalle @var string $base */ ?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Error <?= (int) $codigo ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= e($base) ?>/assets/css/style.css"></head>
<body>
<nav class="menu"><a class="marca" href="<?= e(ruta('tienda/index')) ?>"><?= e(Config::obtener('app.nombre')) ?></a></nav>
<div class="contenedor"><div class="tarjeta centrado">
    <h1>Error <?= (int) $codigo ?></h1>
    <p><?= e($mensaje) ?></p>
    <?php if ($detalle !== ''): ?><p class="ayuda"><?= e($detalle) ?></p><?php endif; ?>
    <p><a class="btn" href="<?= e(ruta('tienda/index')) ?>">Ir al inicio</a>
       <a class="btn gris" href="<?= e(ruta('panel/index')) ?>">Menú principal (HOME)</a></p>
</div></div>
</body></html>
