<h1>Mis compras</h1>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>Venta</th><th>Fecha</th><th class="num">Subtotal</th><th class="num">ITBMS</th><th class="num">Total</th><th>Factura</th></tr>
    <?php foreach ($ventas as $v): ?>
    <tr><td><?= (int) $v['id'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
        <td class="num"><?= e(dinero($v['subtotal'])) ?></td><td class="num"><?= e(dinero($v['itbms'])) ?></td><td class="num"><?= e(dinero($v['total'])) ?></td>
        <td><a class="btn chico" href="<?= e(ruta('compra/factura', ['id' => $v['id']])) ?>">PDF</a></td></tr>
    <?php endforeach; if (!$ventas): ?><tr><td colspan="6">Aún no tienes compras.</td></tr><?php endif; ?>
</table></div>
