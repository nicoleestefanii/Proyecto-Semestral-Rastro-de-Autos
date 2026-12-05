<?php $c = Auth::cliente(); $r = rutaActual(); $n = array_sum($_SESSION['carrito'] ?? []); ?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title><?= e(Config::obtener('app.nombre')) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>"></head>
<body>
<nav class="menu">
    <a class="marca" href="<?= e(ruta('tienda/index')) ?>"><?= e(Config::obtener('app.nombre')) ?></a>
    <a href="<?= e(ruta('tienda/index')) ?>" class="<?= $r === 'tienda/index' || $r === '' ? 'activo' : '' ?>">Inicio</a>
    <a href="<?= e(ruta('tienda/catalogo')) ?>" class="<?= $r === 'tienda/catalogo' ? 'activo' : '' ?>">Catálogo</a>
    <span class="espacio"></span>
    <?php if ($c): ?>
        <a href="<?= e(ruta('compra/mis')) ?>">Mis compras</a>
        <a href="<?= e(ruta('carrito/ver')) ?>">Carrito (<?= (int) $n ?>)</a>
        <form method="post" action="<?= e(ruta('tienda/logout')) ?>"><?= csrf() ?>
            <button class="enlace" type="submit">Salir (<?= e($c['nombre']) ?>)</button></form>
    <?php else: ?>
        <a href="<?= e(ruta('tienda/login')) ?>">Ingresar</a>
        <a href="<?= e(ruta('tienda/registro')) ?>">Crear cuenta</a>
    <?php endif; ?>
    <a href="<?= e(ruta('auth/login')) ?>">Personal</a>
</nav>
<div class="contenedor">
    <?php if ($r !== 'tienda/index' && $r !== ''): ?><a class="volver" href="<?= e(ruta('tienda/index')) ?>">&larr; Volver al inicio (HOME)</a><?php endif; ?>
    <?php if ($flash): ?><div class="alerta <?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div><?php endif; ?>
    <?= $contenido ?>
</div>
<div class="pie"><?= e(Config::obtener('app.nombre')) ?> &middot; Precios en balboas (B/.) &middot; ITBMS 7 % se calcula al comprar</div>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
