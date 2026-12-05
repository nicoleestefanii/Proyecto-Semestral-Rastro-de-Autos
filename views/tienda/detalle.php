<div class="tarjeta"><div class="detalle">
    <div><?php if ($p['imagen']): ?><img src="<?= e(asset('uploads/partes/' . $p['imagen'])) ?>" alt="<?= e($p['nombre']) ?>"><?php else: ?><div class="sin-imagen parte">Sin imagen</div><?php endif; ?></div>
    <div>
        <h1><?= e($p['nombre']) ?></h1>
        <p><strong>Auto:</strong> <?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?><br>
           <strong>Categoría:</strong> <a href="<?= e(ruta('tienda/catalogo', ['categoria_id' => $p['categoria_id']])) ?>"><?= e($p['categoria']) ?></a></p>
        <p class="precio precio-grande"><?= e(dinero($p['precio'])) ?> <small class="nota-chica">+ ITBMS 7 %</small></p>
        <p><strong>Unidades existentes:</strong> <?= (int) $p['cantidad'] ?></p>
        <p><?= nl2br(e($p['descripcion'])) ?></p>
        <?php if ((int) $p['cantidad'] > 0): ?>
            <?php if (Auth::cliente()): ?>
            <form method="post" action="<?= e(ruta('carrito/agregar')) ?>"><?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <label for="cantidad">Cantidad</label>
                <input type="number" id="cantidad" name="cantidad" value="1" min="1" max="<?= (int) $p['cantidad'] ?>" class="campo-corto">
                <p><button class="btn verde" type="submit">Agregar al carrito</button></p>
            </form>
            <?php else: ?><p><a class="btn" href="<?= e(ruta('tienda/login')) ?>">Ingresa para comprar</a></p><?php endif; ?>
        <?php else: ?><p><span class="etiqueta inactivo">Agotada</span></p><?php endif; ?>
    </div>
</div></div>
