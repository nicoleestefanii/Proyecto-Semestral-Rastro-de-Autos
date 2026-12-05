<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title><?= e(Config::obtener('app.nombre')) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>"></head>
<body>
<nav class="menu"><a class="marca" href="<?= e(ruta('tienda/index')) ?>"><?= e(Config::obtener('app.nombre')) ?></a>
    <span class="espacio"></span><a href="<?= e(ruta('tienda/index')) ?>">Ir a la tienda</a></nav>
<div class="contenedor">
    <?php if ($flash): ?><div class="alerta <?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div><?php endif; ?>
    <?= $contenido ?>
</div>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
