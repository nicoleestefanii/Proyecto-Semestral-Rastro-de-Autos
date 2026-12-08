# Examen Semestral # : Sistema de Inventario o Rastro de Autos

**Desarrollo Web (2806) · Grupo 1S3122 · UTP · II Semestre 2026**

📅 Fecha: [07/12/2026]

## 📋 Contenido del Repositorio

Aplicación web para un rastro de autos usados: el personal (Administrador y Operador) registra el inventario de partes con imagen y miniatura, y los compradores consultan la página pública, arman un carrito y compran en línea. Cada compra reduce el inventario y emite una **factura PDF/A firmada digitalmente** (TCPDF + OpenSSL). Las acciones críticas del personal se firman con su llave **RSA** (no repudio) y el sistema genera reportes en **Excel**.

PHP 8 + PDO + MySQL, MVC propio, contratos (interfaces) criptográficos, factura PDF/A firmada y reportes con PhpSpreadsheet.

### 🔗 Enlaces

- 🎥 Video explicativo: [https://utpac-my.sharepoint.com/:f:/g/personal/nicole_pinto_utp_ac_pa/IgDCrI97yk93SbXPVxNoltnfARZOIcHyxizF42BoXNvvQcc?e=ozar0q]
- 🗄️ Backup de la base de datos: [https://utpac-my.sharepoint.com/:f:/g/personal/nicole_pinto_utp_ac_pa/IgDUldzgZM4pRanOPB-e98cpAZjhE1mTkhgxr2m5Lhe4hf8?e=Esyc7U]
- 📄 Documentación completa (UML, requisitos, BD): [`docs/RastrodeAutos.pdf`](docs/RastrodeAutos.pdf)

## 🛠️ Tecnologías Utilizadas

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-D22128?style=for-the-badge&logo=apache&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![WampServer](https://img.shields.io/badge/WampServer-FF0044?style=for-the-badge)
![OpenSSL](https://img.shields.io/badge/OpenSSL-721412?style=for-the-badge&logo=openssl&logoColor=white)

- **Lenguaje / Framework:** PHP 8.1+ (MVC propio, sin framework), HTML, CSS y JavaScript.
- **Base de datos:** MySQL / MariaDB con PDO.
- **Bibliotecas (Composer):** `tecnickcom/tcpdf` (factura PDF/A firmada) y `phpoffice/phpspreadsheet` (Excel).
- **Herramientas:** Git, WampServer, Composer, phpMyAdmin, OpenSSL.

## 🖥️ Capturas de Pantalla y Problemas

### Interfaz Principal

![Página pública](docs/capturas/01.png)

- **Página pública y catálogo:** partes por categoría con miniaturas; el detalle muestra costo y unidades existentes, y la sección «Bondades y valor estratégico».
- **Login y panel del personal:** inicio de sesión con bloqueo por intentos fallidos y menú horizontal según los permisos del rol.

![Login del personal](docs/capturas/02.png)

- **Usuarios y roles (Administrador):** CRUD de usuarios con estado activo 1/0, y roles con permisos ver/crear/editar/eliminar por módulo. El Operador no ve estos módulos.

![Usuarios y roles](docs/capturas/03.png)

- **Inventario de partes:** CRUD con búsqueda por nombre, marca, modelo, año y categoría; subida de imagen grande y miniatura; cada alta o edición queda firmada con RSA.

![Inventario](docs/capturas/04.png)

- **Carrito y compra:** cálculo de subtotal, ITBMS 7 % y total; la compra descuenta las existencias en una transacción.

![Carrito](docs/capturas/05.png)

- **Factura PDF/A firmada:** descripción de la compra, fecha, ITBMS y firma digital con certificado X.509.

![Factura](docs/capturas/06.png)

- **Reportes y estadísticas:** ventas por mes, total por categoría, partes más vendidas y exportación del inventario a Excel.

![Reportes](docs/capturas/07.png)

- **Auditoría de firmas:** verifica cada firma y detecta registros alterados.

![Auditoría](docs/capturas/08.png)

## 📁 Estructura de Carpetas o Directorios

```plaintext
Proyecto-Semestral-Rastro-de-Autos/
├── assets/        # CSS y JavaScript
├── bin/           # Scripts de consola: instalar.php, generar_certificado.php
├── config/        # config.php y config.local.php.example (config.local.php no se sube)
├── contracts/     # Interfaz ServicioCriptografico (programación por contratos)
├── controllers/   # Controladores (login, tienda, carrito, compra, inventario, reportes...)
├── core/          # Núcleo: Database (PDO), Auth, Csrf, Sanitizador, ErrorHandler, EntornoOpenssl
├── database/      # rastro.sql (estructura y datos iniciales)
├── docs/          # Documentación UML, requisitos y diagramas
├── models/        # Modelos: acceso a datos por tabla
├── services/      # Firma RSA/HMAC, llaves, factura PDF, Excel, imágenes
├── storage/       # keys/, cert/, facturas/, logs/ (contenido ignorado por Git)
├── tests/         # Pruebas unitarias y end-to-end (SQLite)
├── uploads/       # Imágenes y miniaturas de las partes
├── views/         # Vistas y layouts
├── index.php      # Controlador frontal (?r=controlador/accion)
└── composer.json  # Dependencias
```

## ▶️ Instrucciones de Ejecución / Uso

1. **Clonar el repositorio** (o copiar la carpeta) dentro de `C:\wamp64\www\`. La carpeta puede llamarse como quieras: la ruta web se detecta sola (en los ejemplos se usa `Proyecto-Semestral-Rastro-de-Autos`).
2. **Instalar dependencias:** `composer install` (omitir si ya existe `vendor/`).
3. **Base de datos:** en phpMyAdmin (`http://localhost/phpmyadmin`) crear la base vacía `rastro_db` (cotejamiento `utf8mb4_unicode_ci`) e **importar el backup `rastro_db.sql`**. Alternativa desde cero: importar `database/rastro.sql` (crea `rastro_db` y los datos iniciales) y luego ejecutar `bin\instalar.php` (paso 5).
4. **Configurar el entorno local:** copiar `config/config.local.php.example` a `config/config.local.php` y ajustar la clave de MySQL, `certificado.clave` y `hmac_secreto`. (`app.url_base` es opcional: solo se define si se necesita forzar la ruta.)
5. **Crear usuarios** (solo si se importó `database/rastro.sql`) con el PHP de WampServer (ajustar la versión):
   ```bash
   cd C:\wamp64\www\Proyecto-Semestral-Rastro-de-Autos
   C:\wamp64\bin\php\php8.3.28\php.exe bin\instalar.php
   ```
   El certificado de las facturas se genera solo al emitir la primera factura. También puede crearse a mano con `bin\generar_certificado.php`.
6. **Abrir** `http://localhost/Proyecto-Semestral-Rastro-de-Autos/` (tienda) o `http://localhost/Proyecto-Semestral-Rastro-de-Autos/index.php?r=auth/login` (personal).

| Usuario | Rol | Contraseña inicial |
|---|---|---|
| `admin` | Administrador | `Admin#2026` |
| `operador` | Operador (categorías, inventario y reportes) | `Operador#2026` |

> Con el backup de la base de datos, las contraseñas son las configuradas por el grupo. Copie también las carpetas `storage/keys/` (llaves privadas cifradas que permiten firmar) y `uploads/` (imágenes y miniaturas de las partes) junto con el backup.

> Cambie las contraseñas desde «Cambiar contraseña» después del primer ingreso.

### Solución de problemas

| Síntoma | Solución |
|---|---|
| `Error getting private key` / no se genera el par de llaves | PHP no encuentra `openssl.cnf`. Se autodetecta junto a PHP; si falla, agregue `'openssl_conf' => 'C:/wamp64/bin/php/php8.3.28/extras/ssl/openssl.cnf'` en `config.local.php` y vuelva a ejecutar `bin/generar_certificado.php`. |
| `Falta TCPDF` / error al exportar Excel | Ejecutar `composer install`. |
| `Unknown database` | Crear `rastro_db` e importar el backup `.sql`. |
| `Access denied` | Revisar `db.usuario` y `db.clave` en `config.local.php`. |
| 404 o sin estilos | Abra el sitio por `http://localhost/<carpeta>/`. Si usa un alias o host virtual, fuerce `app.url_base` en `config.local.php`. |
| La factura PDF no se genera | Revise `storage/logs/app.log`. Debe existir `vendor/` (`composer install`) y OpenSSL activo; el certificado se crea solo. |
| Cuenta bloqueada | Esperar 15 min o `UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE usuario = 'admin';` |


## 👤 Autor y Contexto

- **Integrantes:** Moises Cordero, 3-760-651; Irving Cruz, 8-1050-2455; Ángel Galvez, 8-1038-857; Nicole Pinto, 8-1031-2426
- **Institución:** Universidad Tecnológica de Panamá (UTP) · Facultad de Ingeniería en Sistemas Computacionales
- **Curso:** Desarrollo Web (2806) · Grupo 1S3122 · II Semestre 2026
- **Fecha de Realización:** [07/12/2026]

## 📚 Referencias

- [Win32OpenSSL](https://slproweb.com/products/Win32OpenSSL.html)
- [TCPDF](https://tcpdf.org/) · [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/)
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)