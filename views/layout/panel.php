<?php $s = Auth::staff(); $r = rutaActual(); $inicio = ($r === 'panel/index'); ?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Panel - <?= e(Config::obtener('app.nombre')) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>"></head>
<body>
<nav class="menu">
    <a class="marca" href="<?= e(ruta('panel/index')) ?>"><?= e(Config::obtener('app.nombre')) ?></a>
    <a href="<?= e(ruta('panel/index')) ?>" class="<?= $inicio ? 'activo' : '' ?>">Inicio</a>
    <?php if (puede('usuarios')): ?><a href="<?= e(ruta('usuario/index')) ?>" class="<?= str_starts_with($r, 'usuario/') ? 'activo' : '' ?>">Usuarios</a><?php endif; ?>
    <?php if (puede('roles')): ?><a href="<?= e(ruta('rol/index')) ?>" class="<?= str_starts_with($r, 'rol/') ? 'activo' : '' ?>">Roles</a><?php endif; ?>
    <?php if (puede('categorias')): ?><a href="<?= e(ruta('categoria/index')) ?>" class="<?= str_starts_with($r, 'categoria/') ? 'activo' : '' ?>">Categorías</a><?php endif; ?>
    <?php if (puede('inventario')): ?><a href="<?= e(ruta('parte/index')) ?>" class="<?= str_starts_with($r, 'parte/') ? 'activo' : '' ?>">Inventario</a><?php endif; ?>
    <?php if (puede('reportes')): ?><a href="<?= e(ruta('reporte/index')) ?>" class="<?= str_starts_with($r, 'reporte/') ? 'activo' : '' ?>">Reportes</a><?php endif; ?>
    <?php if (puede('auditoria')): ?><a href="<?= e(ruta('auditoria/index')) ?>" class="<?= str_starts_with($r, 'auditoria/') ? 'activo' : '' ?>">Auditoría</a><?php endif; ?>
    <span class="espacio"></span>
    <a href="<?= e(ruta('perfil/password')) ?>">Cambiar contraseña</a>
    <a href="<?= e(ruta('tienda/index')) ?>">Tienda</a>
    <form method="post" action="<?= e(ruta('auth/logout')) ?>"><?= csrf() ?>
        <button class="enlace" type="submit">Salir (<?= e($s['usuario'] ?? '') ?>)</button></form>
</nav>
<div class="contenedor">
    <?php if (!$inicio): ?><a class="volver" href="<?= e(ruta('panel/index')) ?>">&larr; Volver al menú principal (HOME)</a><?php endif; ?>
    <?php if ($flash): ?><div class="alerta <?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div><?php endif; ?>
    <?= $contenido ?>
</div>
<div class="pie"><?= e(Config::obtener('app.nombre')) ?> &middot; APAELECTRIC S.A.</div>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body></html>
