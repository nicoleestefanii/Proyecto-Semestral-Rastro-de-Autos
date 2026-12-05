<div class="tarjeta">
    <h1>Compra registrada</h1>
    <p>Venta No. <strong><?= (int) $v['id'] ?></strong> &middot; <?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></p>
    <div class="contenedor-tabla"><table class="datos">
        <tr><th>Parte</th><th class="num">Cant.</th><th class="num">Precio</th><th class="num">Subtotal</th></tr>
        <?php foreach ($v['detalle'] as $d): ?><tr><td><?= e($d['nombre_parte']) ?></td><td class="num"><?= (int) $d['cantidad'] ?></td>
            <td class="num"><?= e(dinero($d['precio_unitario'])) ?></td><td class="num"><?= e(dinero($d['subtotal'])) ?></td></tr><?php endforeach; ?>
    </table></div>
    <div class="totales">
        <div><span>Subtotal</span><span><?= e(dinero($v['subtotal'])) ?></span></div>
        <div><span>ITBMS (7 %)</span><span><?= e(dinero($v['itbms'])) ?></span></div>
        <div class="total"><span>Total</span><span><?= e(dinero($v['total'])) ?></span></div>
    </div>
    <p><a class="btn verde" href="<?= e(ruta('compra/factura', ['id' => $v['id']])) ?>">Ver factura PDF</a>
       <a class="btn gris" href="<?= e(ruta('tienda/catalogo')) ?>">Seguir comprando</a></p>
</div>
