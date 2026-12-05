<h1>Carrito de compras</h1>
<?php if (!$lineas): ?>
    <div class="tarjeta"><p>Tu carrito está vacío.</p><a class="btn" href="<?= e(ruta('tienda/catalogo')) ?>">Ver catálogo</a></div>
<?php else: ?>
<form method="post" action="<?= e(ruta('carrito/actualizar')) ?>"><?= csrf() ?>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Parte</th><th class="num">Precio</th><th>Cantidad</th><th class="num">Subtotal</th><th></th></tr>
    <?php $todoDisponible = true; foreach ($lineas as $l): $p = $l['parte']; if (!$l['disponible']) { $todoDisponible = false; } ?>
    <tr><td><a href="<?= e(ruta('tienda/detalle', ['id' => $p['id']])) ?>"><?= e($p['nombre']) ?></a>
            <small class="ayuda"><?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?></small>
            <?php if (!$l['disponible']): ?><br><span class="etiqueta inactivo">Existencias insuficientes (<?= (int) $p['cantidad'] ?>)</span><?php endif; ?></td>
        <td class="num"><?= e(dinero($p['precio'])) ?></td>
        <td><input type="number" name="cantidad[<?= (int) $p['id'] ?>]" value="<?= (int) $l['cantidad'] ?>" min="0" max="<?= (int) $p['cantidad'] ?>" class="campo-corto" aria-label="Cantidad de <?= e($p['nombre']) ?>"></td>
        <td class="num"><?= e(dinero($l['subtotal'])) ?></td>
        <td><button class="btn chico gris" type="submit" formaction="<?= e(ruta('carrito/quitar')) ?>" name="id" value="<?= (int) $p['id'] ?>">Quitar</button></td></tr>
    <?php endforeach; ?>
</table></div>
<p><button class="btn gris" type="submit">Actualizar cantidades</button></p>
</form>
<div class="tarjeta totales">
    <div><span>Subtotal</span><span><?= e(dinero($subtotal)) ?></span></div>
    <div><span>ITBMS (7 %)</span><span><?= e(dinero($itbms)) ?></span></div>
    <div class="total"><span>Total</span><span><?= e(dinero($total)) ?></span></div>
    <form method="post" action="<?= e(ruta('compra/confirmar')) ?>" data-confirm="¿Confirmar la compra por <?= e(dinero($total)) ?>?"><?= csrf() ?>
        <p><button class="btn verde" type="submit" <?= $todoDisponible ? '' : 'disabled' ?>>Confirmar compra</button></p>
    </form>
</div>
<?php endif; ?>
