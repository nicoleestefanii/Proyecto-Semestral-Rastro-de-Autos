<?php
// auto_prepend_file del servidor de pruebas: inyecta la BD SQLite antes del index.php
$base = dirname(__DIR__);
require_once $base . '/core/Config.php';
Config::cargar(require $base . '/config/config.php');
require_once $base . '/core/Autoloader.php';
Autoloader::registrar($base);
require_once __DIR__ . '/sqlite_soporte.php';
Database::inyectar(sqlite_abrir(getenv('RASTRO_TEST_DB')));
