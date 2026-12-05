<div class="hero">
    <h1>Partes de autos usados</h1>
    <p>Inventario del rastro con precio, existencias y fotografía de cada pieza. Busca por categoría, marca o nombre y compra en línea con factura firmada digitalmente.</p>
    <a class="btn verde" href="<?= e(ruta('tienda/catalogo')) ?>">Ver catálogo</a>
</div>

<h2>Categorías</h2>
<div class="modulos">
    <?php foreach ($categorias as $c): ?>
    <a class="modulo" href="<?= e(ruta('tienda/catalogo', ['categoria_id' => $c['id']])) ?>">
        <strong><?= e($c['nombre']) ?></strong><span><?= (int) $c['total_partes'] ?> parte(s). <?= e($c['descripcion']) ?></span></a>
    <?php endforeach; if (!$categorias): ?><p>Aún no hay partes publicadas.</p><?php endif; ?>
</div>

<h2 class="separado">Últimos ingresos</h2>
<div class="rejilla">
    <?php foreach ($recientes as $p): ?>
    <a class="parte" href="<?= e(ruta('tienda/detalle', ['id' => $p['id']])) ?>">
        <?php if ($p['miniatura']): ?><img src="<?= e(asset('uploads/miniaturas/' . $p['miniatura'])) ?>" alt="<?= e($p['nombre']) ?>"><?php else: ?><div class="sin-imagen">Sin imagen</div><?php endif; ?>
        <div class="cuerpo"><div class="nombre"><?= e($p['nombre']) ?></div>
            <small><?= e($p['marca'] . ' ' . $p['modelo'] . ' ' . $p['anio']) ?></small>
            <div class="precio"><?= e(dinero($p['precio'])) ?></div>
            <small><?= (int) $p['cantidad'] > 0 ? (int) $p['cantidad'] . ' en existencia' : 'Agotada' ?></small></div></a>
    <?php endforeach; ?>
</div>

<h2 class="separado">Bondades y valor estratégico del sistema</h2>
<div class="valor">
    <div class="tarjeta"><h3>Seguridad según OWASP</h3>
        <p>Consultas con sentencias preparadas (PDO) contra inyección SQL, escape de toda salida contra XSS, token CSRF en cada formulario y bloqueo de cuenta tras 5 intentos fallidos.</p>
        <p class="ayuda">Valor: reduce el riesgo de fuga o alteración de datos de clientes e inventario.</p></div>
    <div class="tarjeta"><h3>Arquitectura orientada a objetos</h3>
        <p>Modelos, controladores y vistas separados (MVC). Usuarios, inventario, ventas y firmas son clases independientes con una sola conexión a la base de datos.</p>
        <p class="ayuda">Valor: se agregan reportes o módulos nuevos sin modificar los existentes; menor costo de mantenimiento.</p></div>
    <div class="tarjeta"><h3>Integridad y no repudio</h3>
        <p>Cada alta, cambio o baja del inventario se firma con la llave RSA privada del usuario, protegida con su contraseña. La llave pública permite verificar la firma en cualquier momento.</p>
        <p class="ayuda">Valor: ningún usuario puede negar una acción registrada con su firma.</p></div>
    <div class="tarjeta"><h3>Resiliencia técnica</h3>
        <p>Una capa de abstracción criptográfica elige el algoritmo según el entorno: Argon2id o bcrypt para contraseñas; RSA-SHA256 o HMAC-SHA256 para firmas.</p>
        <p class="ayuda">Valor: el sistema sigue operando si cambia la configuración del servidor.</p></div>
    <div class="tarjeta"><h3>Facturación con ITBMS</h3>
        <p>Cada compra descuenta existencias en una transacción, calcula el ITBMS del 7 % y emite una factura PDF/A firmada digitalmente.</p>
        <p class="ayuda">Valor: inventario y ventas siempre coinciden; documento verificable por el cliente.</p></div>
</div>
