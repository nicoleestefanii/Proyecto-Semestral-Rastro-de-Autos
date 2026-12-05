<div class="tarjeta"><div class="detalle">
    <div><?php if ($p['imagen']): ?><img src="<?= e(asset('uploads/partes/' . $p['imagen'])) ?>" alt="<?= e($p['nombre']) ?>"><?php endif; ?></div>
    <div>
        <h1><?= e($p['nombre']) ?></h1>
        <p><span class="etiqueta <?= (int) $p['activo'] ? 'activo' : 'inactivo' ?>"><?= (int) $p['activo'] ? 'Activa' : 'Deshabilitada' ?></span></p>
        <table class="datos">
            <tr><td>Auto</td><td><?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?></td></tr>
            <tr><td>Categoría</td><td><?= e($p['categoria']) ?> <?= $p['seccion'] ? '(' . e($p['seccion']) . ')' : '' ?></td></tr>
            <tr><td>Precio</td><td><?= e(dinero($p['precio'])) ?></td></tr>
            <tr><td>Existencia</td><td><?= (int) $p['cantidad'] ?></td></tr>
            <tr><td>Fecha de creación</td><td><?= e(date('d/m/Y H:i', strtotime($p['creado_en']))) ?></td></tr>
            <tr><td>Registrada por</td><td><?= e($p['creado_por_usuario']) ?></td></tr>
        </table>
        <p><?= nl2br(e($p['descripcion'])) ?></p>
        <p><a class="btn gris" href="<?= e(ruta('parte/index')) ?>">Volver al listado</a></p>
    </div>
</div></div>
