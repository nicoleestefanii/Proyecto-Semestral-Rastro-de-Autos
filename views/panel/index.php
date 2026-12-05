<h1>Menú principal</h1>
<p>Bienvenido, <?= e($staff['nombre']) ?> <span class="etiqueta activo"><?= e($staff['rol']) ?></span></p>
<div class="modulos">
    <?php if (puede('usuarios')): ?><a class="modulo" href="<?= e(ruta('usuario/index')) ?>"><strong>Usuarios</strong><span>Agregar, modificar, buscar y deshabilitar usuarios.</span></a><?php endif; ?>
    <?php if (puede('roles')): ?><a class="modulo" href="<?= e(ruta('rol/index')) ?>"><strong>Roles y permisos</strong><span>Alcance de cada rol por módulo.</span></a><?php endif; ?>
    <?php if (puede('categorias')): ?><a class="modulo" href="<?= e(ruta('categoria/index')) ?>"><strong>Categorías</strong><span>Secciones según la ubicación de las partes.</span></a><?php endif; ?>
    <?php if (puede('inventario')): ?><a class="modulo" href="<?= e(ruta('parte/index')) ?>"><strong>Inventario</strong><span>Partes de autos, imágenes, precios y existencias.</span></a><?php endif; ?>
    <?php if (puede('reportes')): ?><a class="modulo" href="<?= e(ruta('reporte/index')) ?>"><strong>Reportes</strong><span>Excel de inventario y estadísticas de ventas.</span></a><?php endif; ?>
    <?php if (puede('auditoria')): ?><a class="modulo" href="<?= e(ruta('auditoria/index')) ?>"><strong>Auditoría</strong><span>Verificación de firmas digitales (no repudio).</span></a><?php endif; ?>
    <a class="modulo" href="<?= e(ruta('perfil/password')) ?>"><strong>Cambiar contraseña</strong><span>Actualiza tu contraseña y la protección de tu llave.</span></a>
    <a class="modulo" href="<?= e(ruta('tienda/index')) ?>"><strong>Ver tienda pública</strong><span>Página que ven los compradores.</span></a>
</div>
