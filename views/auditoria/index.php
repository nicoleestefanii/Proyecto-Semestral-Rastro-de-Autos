<h1>Auditoría de firmas digitales</h1>
<p class="ayuda">Cada acción sobre el inventario se firma con la llave privada del usuario. Aquí se verifica cada firma con su llave pública.</p>
<div class="contenedor-tabla"><table class="datos">
    <tr><th>#</th><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Algoritmo</th><th>Firma</th></tr>
    <?php foreach ($firmas as $f): ?>
    <tr><td><?= (int) $f['id'] ?></td><td><?= e($f['firmado_en']) ?></td><td><?= e($f['usuario']) ?></td><td><?= e($f['accion']) ?></td>
        <td><?= e($f['entidad'] . ' #' . $f['entidad_id']) ?></td><td><?= e($f['algoritmo']) ?></td>
        <td><span class="etiqueta <?= $f['valida'] ? 'valida' : 'invalida' ?>"><?= $f['valida'] ? 'Válida' : 'No válida' ?></span></td></tr>
    <?php endforeach; if (!$firmas): ?><tr><td colspan="7">Aún no hay firmas registradas.</td></tr><?php endif; ?>
</table></div>
