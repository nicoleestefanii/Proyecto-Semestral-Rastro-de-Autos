<?php
/**
 * Soporte para pruebas SIN MySQL: crea una BD SQLite con el mismo esquema y
 * traduce las pocas funciones propias de MySQL que usan los modelos.
 * Solo para pruebas; la aplicación real usa MySQL.
 */
final class PdoSqlite extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $q = str_replace(' FOR UPDATE', '', $query);
        $q = preg_replace("/DATE_FORMAT\(([\w.]+), '%Y-%m'\)/", "strftime('%Y-%m', $1)", $q);
        $q = preg_replace('/YEAR\(([\w.]+)\)/', "CAST(strftime('%Y', $1) AS INTEGER)", $q);
        $q = preg_replace('/\bIF\(/', 'IIF(', $q);
        $q = preg_replace('/DATE_ADD\(NOW\(\), INTERVAL \? MINUTE\)/', "datetime('now', '+' || ? || ' minutes')", $q);
        $q = str_replace('intentos_fallidos + 1 >= ?', 'intentos_fallidos + 1 >= CAST(? AS INTEGER)', $q);  // MySQL convierte solo
        return parent::prepare($q, $options);
    }
}

function sqlite_abrir(string $archivo): PdoSqlite
{
    $pdo = new PdoSqlite('sqlite:' . $archivo);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function sqlite_esquema(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, descripcion TEXT, activo INTEGER NOT NULL DEFAULT 1);
CREATE TABLE modulos (id INTEGER PRIMARY KEY AUTOINCREMENT, clave TEXT NOT NULL UNIQUE, nombre TEXT NOT NULL);
CREATE TABLE rol_modulo (rol_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE, modulo_id INTEGER NOT NULL REFERENCES modulos(id) ON DELETE CASCADE,
  ver INTEGER NOT NULL DEFAULT 0, crear INTEGER NOT NULL DEFAULT 0, editar INTEGER NOT NULL DEFAULT 0, eliminar INTEGER NOT NULL DEFAULT 0, PRIMARY KEY (rol_id, modulo_id));
CREATE TABLE usuarios (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, apellido TEXT NOT NULL, usuario TEXT NOT NULL UNIQUE, email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL, rol_id INTEGER NOT NULL REFERENCES roles(id), activo INTEGER NOT NULL DEFAULT 1, intentos_fallidos INTEGER NOT NULL DEFAULT 0,
  bloqueado_hasta TEXT, creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, actualizado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE llaves_usuario (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INTEGER NOT NULL REFERENCES usuarios(id), llave_publica TEXT NOT NULL,
  archivo_privada TEXT NOT NULL, activa INTEGER NOT NULL DEFAULT 1, creada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE categorias (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, seccion TEXT, descripcion TEXT, activo INTEGER NOT NULL DEFAULT 1);
CREATE TABLE partes (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, descripcion TEXT, categoria_id INTEGER NOT NULL REFERENCES categorias(id),
  marca TEXT NOT NULL, modelo TEXT NOT NULL, anio INTEGER NOT NULL, precio REAL NOT NULL, cantidad INTEGER NOT NULL DEFAULT 0, imagen TEXT, miniatura TEXT,
  activo INTEGER NOT NULL DEFAULT 1, creado_por INTEGER NOT NULL REFERENCES usuarios(id), creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE firmas_registro (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INTEGER NOT NULL REFERENCES usuarios(id), llave_id INTEGER REFERENCES llaves_usuario(id),
  algoritmo TEXT NOT NULL, entidad TEXT NOT NULL, entidad_id INTEGER NOT NULL, accion TEXT NOT NULL, carga TEXT NOT NULL, firma TEXT NOT NULL,
  firmado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE clientes (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, email TEXT NOT NULL UNIQUE, telefono TEXT, password_hash TEXT NOT NULL,
  activo INTEGER NOT NULL DEFAULT 1, creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE ventas (id INTEGER PRIMARY KEY AUTOINCREMENT, cliente_id INTEGER NOT NULL REFERENCES clientes(id), fecha TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  subtotal REAL NOT NULL, itbms REAL NOT NULL, total REAL NOT NULL, factura_pdf TEXT, factura_sha256 TEXT);
CREATE TABLE venta_detalle (id INTEGER PRIMARY KEY AUTOINCREMENT, venta_id INTEGER NOT NULL REFERENCES ventas(id) ON DELETE CASCADE,
  parte_id INTEGER NOT NULL REFERENCES partes(id), nombre_parte TEXT NOT NULL, cantidad INTEGER NOT NULL, precio_unitario REAL NOT NULL, subtotal REAL NOT NULL);
INSERT INTO roles (id, nombre, descripcion) VALUES (1,'Administrador','Control total'),(2,'Operador','Alimenta el inventario');
INSERT INTO modulos (id, clave, nombre) VALUES (1,'usuarios','Usuarios'),(2,'roles','Roles'),(3,'categorias','Categorías'),(4,'inventario','Inventario'),(5,'reportes','Reportes'),(6,'auditoria','Auditoría');
INSERT INTO rol_modulo (rol_id, modulo_id, ver, crear, editar, eliminar) SELECT 1, id, 1,1,1,1 FROM modulos;
INSERT INTO rol_modulo (rol_id, modulo_id, ver, crear, editar, eliminar) SELECT 2, id, 1,1,1,1 FROM modulos WHERE clave IN ('categorias','inventario','reportes');
INSERT INTO categorias (nombre, seccion, descripcion) VALUES ('Carrocería','Bodega A','Puertas'),('Motor','Bodega B','Motores');
SQL);
}
