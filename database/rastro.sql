-- =====================================================================
-- Sistema de Inventario o Rastro de Autos - APAELECTRIC S.A.
-- Script de base de datos (MySQL 5.7+ / MariaDB 10.3+)
-- Curso: Desarrollo Web (2806) - Grupo 1S3122 - II Semestre 2026
-- =====================================================================
CREATE DATABASE IF NOT EXISTS rastro_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rastro_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS venta_detalle, ventas, clientes, firmas_registro, partes, categorias,
    llaves_usuario, usuarios, rol_modulo, modulos, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Roles y permisos
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(50)  NOT NULL,
    descripcion VARCHAR(200) NULL,
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE modulos (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave  VARCHAR(30)  NOT NULL,
    nombre VARCHAR(60)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_modulos_clave (clave)
) ENGINE=InnoDB;

CREATE TABLE rol_modulo (
    rol_id    INT UNSIGNED NOT NULL,
    modulo_id INT UNSIGNED NOT NULL,
    ver       TINYINT(1) NOT NULL DEFAULT 0,
    crear     TINYINT(1) NOT NULL DEFAULT 0,
    editar    TINYINT(1) NOT NULL DEFAULT 0,
    eliminar  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (rol_id, modulo_id),
    CONSTRAINT fk_rm_rol    FOREIGN KEY (rol_id)    REFERENCES roles(id)   ON DELETE CASCADE,
    CONSTRAINT fk_rm_modulo FOREIGN KEY (modulo_id) REFERENCES modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Usuarios administrativos / operadores
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre            VARCHAR(60)  NOT NULL,
    apellido          VARCHAR(60)  NOT NULL,
    usuario           VARCHAR(30)  NOT NULL,
    email             VARCHAR(120) NOT NULL,
    password_hash     VARCHAR(255) NOT NULL,
    rol_id            INT UNSIGNED NOT NULL,
    activo            TINYINT(1)   NOT NULL DEFAULT 1,      -- 1 = activo, 0 = deshabilitado
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME NULL,
    creado_en         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_usuario (usuario),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_rol (rol_id),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- Solo se guarda la llave PUBLICA en la BD. La privada va cifrada (AES-256)
-- en un archivo fuera de la BD, protegida con la contraseña del usuario.
CREATE TABLE llaves_usuario (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id       INT UNSIGNED NOT NULL,
    llave_publica    TEXT         NOT NULL,
    archivo_privada  VARCHAR(120) NOT NULL,
    activa           TINYINT(1)   NOT NULL DEFAULT 1,
    creada_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_llaves_usuario (usuario_id, activa),
    CONSTRAINT fk_llaves_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Inventario
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(60)  NOT NULL,
    seccion     VARCHAR(80)  NULL,          -- ubicacion fisica de las partes
    descripcion VARCHAR(200) NULL,
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE partes (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(100) NOT NULL,
    descripcion    TEXT         NULL,
    categoria_id   INT UNSIGNED NOT NULL,
    marca          VARCHAR(50)  NOT NULL,
    modelo         VARCHAR(50)  NOT NULL,
    anio           SMALLINT UNSIGNED NOT NULL,
    precio         DECIMAL(10,2) NOT NULL,
    cantidad       INT UNSIGNED NOT NULL DEFAULT 0,
    imagen         VARCHAR(120) NULL,       -- imagen grande
    miniatura      VARCHAR(120) NULL,       -- thumbnail
    activo         TINYINT(1)   NOT NULL DEFAULT 1,
    creado_por     INT UNSIGNED NOT NULL,
    creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_partes_categoria (categoria_id),
    KEY idx_partes_nombre (nombre),
    KEY idx_partes_auto (marca, modelo, anio),
    CONSTRAINT fk_partes_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    CONSTRAINT fk_partes_usuario   FOREIGN KEY (creado_por)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Firmas digitales RSA de acciones criticas (no repudio)
CREATE TABLE firmas_registro (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    llave_id   INT UNSIGNED NULL,           -- NULL solo si se uso el respaldo HMAC
    algoritmo  VARCHAR(30)  NOT NULL,
    entidad    VARCHAR(30)  NOT NULL,
    entidad_id INT UNSIGNED NOT NULL,
    accion     VARCHAR(20)  NOT NULL,
    carga      TEXT         NOT NULL,       -- datos firmados (JSON canonico)
    firma      TEXT         NOT NULL,       -- base64
    firmado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_firmas_entidad (entidad, entidad_id),
    CONSTRAINT fk_firmas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_firmas_llave   FOREIGN KEY (llave_id)   REFERENCES llaves_usuario(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Compradores y ventas
-- ---------------------------------------------------------------------
CREATE TABLE clientes (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(100) NOT NULL,
    email         VARCHAR(120) NOT NULL,
    telefono      VARCHAR(20)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_email (email)
) ENGINE=InnoDB;

CREATE TABLE ventas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id     INT UNSIGNED NOT NULL,
    fecha          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal       DECIMAL(10,2) NOT NULL,
    itbms          DECIMAL(10,2) NOT NULL,       -- 7 %
    total          DECIMAL(10,2) NOT NULL,
    factura_pdf    VARCHAR(120)  NULL,
    factura_sha256 CHAR(64)      NULL,
    PRIMARY KEY (id),
    KEY idx_ventas_fecha (fecha),
    CONSTRAINT fk_ventas_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB;

CREATE TABLE venta_detalle (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    venta_id        INT UNSIGNED NOT NULL,
    parte_id        INT UNSIGNED NOT NULL,
    nombre_parte    VARCHAR(100) NOT NULL,
    cantidad        INT UNSIGNED NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_vd_venta (venta_id),
    KEY idx_vd_parte (parte_id),
    CONSTRAINT fk_vd_venta FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
    CONSTRAINT fk_vd_parte FOREIGN KEY (parte_id) REFERENCES partes(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Datos iniciales (los usuarios se crean con bin/instalar.php porque
-- requieren hash de contraseña y par de llaves RSA)
-- ---------------------------------------------------------------------
INSERT INTO roles (id, nombre, descripcion) VALUES
 (1, 'Administrador', 'Control total del sistema'),
 (2, 'Operador',      'Alimenta el inventario; sin acceso a usuarios ni roles');

INSERT INTO modulos (id, clave, nombre) VALUES
 (1, 'usuarios',   'Usuarios'),
 (2, 'roles',      'Roles y permisos'),
 (3, 'categorias', 'Categorías'),
 (4, 'inventario', 'Inventario'),
 (5, 'reportes',   'Reportes y estadísticas'),
 (6, 'auditoria',  'Auditoría de firmas');

-- Administrador: todo
INSERT INTO rol_modulo (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 1, id, 1, 1, 1, 1 FROM modulos;

-- Operador: todo excepto usuarios, roles y auditoria
INSERT INTO rol_modulo (rol_id, modulo_id, ver, crear, editar, eliminar)
SELECT 2, id, 1, 1, 1, 1 FROM modulos WHERE clave IN ('categorias', 'inventario', 'reportes');

INSERT INTO categorias (nombre, seccion, descripcion) VALUES
 ('Carrocería',  'Bodega A - Estante 1', 'Puertas, capós, guardafangos, parachoques'),
 ('Motor',       'Bodega B - Estante 1', 'Motores, culatas, bombas, alternadores'),
 ('Vidrios y espejos', 'Bodega A - Estante 3', 'Parabrisas, vidrios laterales, retrovisores'),
 ('Suspensión y frenos', 'Bodega C - Estante 2', 'Amortiguadores, discos, pastillas'),
 ('Eléctrico',   'Bodega C - Estante 1', 'Faros, calaveras, módulos, cableado'),
 ('Interior',    'Bodega A - Estante 4', 'Asientos, tableros, consolas');
