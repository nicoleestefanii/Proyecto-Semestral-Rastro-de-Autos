<?php /** Tarjeta de una parte (miniatura, nombre, auto, precio, existencias). Espera $p. */ ?>
<a class="parte" href="<?= e(ruta('tienda/detalle', ['id' => $p['id']])) ?>">
    <?php if ($p['miniatura']): ?><img src="<?= e(asset('uploads/miniaturas/' . $p['miniatura'])) ?>" alt="<?= e($p['nombre']) ?>"><?php else: ?><div class="sin-imagen">Sin imagen</div><?php endif; ?>
    <div class="cuerpo"><div class="nombre"><?= e($p['nombre']) ?></div>
        <small><?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?></small>
        <div class="precio"><?= e(dinero($p['precio'])) ?></div>
        <small><?= (int) $p['cantidad'] > 0 ? (int) $p['cantidad'] . ' en existencia' : 'Agotada' ?></small></div></a>
