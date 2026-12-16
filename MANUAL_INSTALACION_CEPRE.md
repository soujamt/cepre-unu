# UNIVERSIDAD NACIONAL DE UCAYALI
## CENTRO PREUNIVERSITARIO - CEPRE UNU
### MANUAL DE INSTALACION DEL SISTEMA

**Versión:** 1.7  
**Sistema:** CEPRE UNU  
**Dirigido a:** personal técnico, soporte, desarrollo e implementación  
**Fecha:** Diciembre 2026

> **Cambios en la versión 1.1:** se agregó la sección 6.16, sobre la instalación automatizada con scripts y el uso del sistema en una red local con IP estática.

> **Cambios en la versión 1.2:** el frontend pasó a Inertia 3 con React 19 y TypeScript (antes Livewire y Flux). Ahora se requiere **Node.js 20.19+ o 22.12+**; los scripts de Windows lo verifican y `iniciar-red-local` recompila los assets cuando el código cambió. Se agregaron la actualización a esta versión (6.16.10) y el despliegue automático en DOM Cloud (15.3).

> **Cambios en la versión 1.3:** sincronización automática de las hojas DATA y PAGOS con el Drive de CEPRE UNU virtual (6.16.11).

> **Cambios en la versión 1.5:** comando `cepre:limpiar-datos` para dejar el sistema listo para el proceso real, con respaldo previo (6.16.13).

> **Cambios en la versión 1.4:** documentos escaneados de exonerados y becas (constancias y resoluciones): carpeta, respaldo, límite de subida de PHP y limpieza diaria (6.16.12). `actualizar-sistema` e `instalar-entorno` cierran los procesos de Node del proyecto antes de reinstalar las dependencias JS y reintentan una vez si `npm ci` falla (6.16.8).

> **Cambios en la versión 1.6:** después de actualizar, el sistema muestra a cada usuario las novedades de la versión. Para registrar lo que trae una actualización, se agregan sus cambios al inicio de `config/novedades.php` antes de subirla (6.16.7).

> **Cambios en la versión 1.7:** actualización a la versión 1.8 del sistema (sedes, filiales y convenios), con las revisiones que hay que hacer antes de volver a inscribir (6.16.14). Las novedades pueden llevar capturas de pantalla con los pasos numerados (6.16.7).

---

## Índice

1. Introducción
2. Objetivo del documento
3. Alcance
4. Arquitectura general recomendada
5. Requisitos del sistema
6. Instalación local en Windows con Herd y MySQL
7. Verificación de la instalación local
8. Estructura recomendada de variables `.env`
9. Instalación en Ubuntu Server para producción
10. Configuración del servidor web Nginx
11. Configuración de permisos y almacenamiento
12. Configuración de base de datos en producción
13. Configuración final de Laravel en producción
14. Cola, cron y tareas recomendadas
15. Despliegue inicial, actualización y despliegue automático
16. Checklist de validación final
17. Solución de problemas frecuentes
18. Recomendaciones de seguridad
19. Referencias oficiales consultadas

---

## 1. Introducción

El presente documento describe el procedimiento de instalación del sistema CEPRE UNU en dos escenarios distintos:

1. un entorno local de trabajo sobre Windows utilizando Laravel Herd y MySQL;
2. un entorno de producción sobre Ubuntu Server utilizando Nginx, PHP-FPM y MySQL.

La guía ha sido elaborada tomando como referencia la configuración real del proyecto y las prácticas recomendadas para aplicaciones Laravel con compilación frontend por Vite, almacenamiento público de archivos y uso de base de datos MySQL.

## 2. Objetivo del documento

Este manual tiene como objetivos:

1. facilitar una instalación ordenada y repetible del sistema;
2. reducir errores durante la puesta en marcha;
3. dejar claramente diferenciados los pasos de desarrollo local y producción;
4. servir como guía institucional de despliegue y mantenimiento inicial.

## 3. Alcance

Este documento cubre:

- instalación del sistema en Windows local;
- configuración de Herd;
- configuración de MySQL local;
- instalación del sistema en Ubuntu Server;
- configuración de Nginx;
- configuración de PHP-FPM;
- configuración de Laravel;
- pasos de despliegue inicial;
- validaciones posteriores a la instalación.

No cubre:

- balanceadores de carga;
- alta disponibilidad;
- contenedores Docker;
- integración CI/CD;
- hardening avanzado de infraestructura;
- copias de seguridad automatizadas a nivel institucional.

## 4. Arquitectura general recomendada

### 4.1. Ambiente local Windows

Componentes recomendados:

- Windows 10 o superior;
- Laravel Herd;
- Herd Pro para MySQL local integrado;
- Node.js 22 LTS (el que incluye Herd, si su versión es 20.19+ o 22.12+);
- PHP incluido por Herd;
- Composer incluido por Herd;
- proyecto Laravel servido en dominio `.test`.

### 4.2. Ambiente de producción Ubuntu

Componentes recomendados:

- Ubuntu Server 22.04 LTS o superior;
- Nginx;
- PHP 8.4 y PHP-FPM;
- Composer;
- Node.js 22 LTS;
- MySQL 8;
- Laravel en modo producción;
- SSL mediante Let’s Encrypt;
- Supervisor opcional para cola;
- cron para automatizaciones del framework, si luego se incorporan tareas programadas.

## 5. Requisitos del sistema

Según la configuración actual del proyecto, se recomienda trabajar con:

- PHP 8.4 o superior;
- Composer;
- Node.js 20.19+ o 22.12+ (lo exige Vite 8; se recomienda Node.js 22 LTS);
- NPM;
- MySQL o MariaDB;
- extensiones comunes de PHP para Laravel:
  - `bcmath`
  - `ctype`
  - `curl`
  - `dom`
  - `fileinfo`
  - `mbstring`
  - `openssl`
  - `pdo`
  - `pdo_mysql`
  - `tokenizer`
  - `xml`
  - `zip`

El proyecto utiliza además:

- Laravel 13;
- Inertia 3 con React 19 y TypeScript;
- shadcn/ui;
- Tailwind CSS 4;
- Vite 8;
- Laravel Wayfinder, que genera las rutas tipadas del frontend durante `npm run build` (por eso la compilación necesita PHP en el PATH);
- `maatwebsite/excel`.

## 6. Instalación local en Windows con Herd y MySQL

## 6.1. Consideraciones importantes

Laravel Herd en Windows incluye PHP, Nginx, Composer, Node.js y otras utilidades de desarrollo. Sin embargo, la documentación oficial indica que la administración integrada de MySQL forma parte de `Herd Pro`. Por tanto:

1. si se desea usar MySQL administrado desde Herd, se requiere `Herd Pro`;
2. si solo se dispone de Herd estándar, puede usarse un MySQL externo instalado por separado.

Este manual asume que se utilizará `Herd Pro` con MySQL local.

## 6.2. Instalar Laravel Herd

1. Descargar Laravel Herd para Windows desde su sitio oficial.
2. Ejecutar el instalador con privilegios de administrador.
3. Completar la instalación.
4. Abrir una nueva terminal y validar que Herd dejó disponibles los binarios principales.

Comandos de verificación:

```powershell
herd --version
php --version
composer --version
node --version
npm --version
```

Resultado esperado:

- los comandos deben responder correctamente;
- no debe aparecer error de binario no encontrado.

## 6.3. Mejorar el rendimiento de Herd en Windows

La documentación oficial de Herd indica que Windows Defender puede degradar el rendimiento si analiza continuamente la carpeta de configuración de Herd.

Se recomienda excluir:

```text
%USERPROFILE%\.config\herd
```

Esta exclusión ayuda a evitar lentitud innecesaria en proyectos locales.

## 6.4. Preparar la carpeta del proyecto

Herd sirve automáticamente los proyectos ubicados en rutas “parked” o directorios enlazados.

La ruta por defecto que Herd estaciona es:

```text
%USERPROFILE%\Herd
```

Opciones recomendadas:

1. colocar el proyecto dentro de `%USERPROFILE%\Herd`;
2. o enlazar manualmente el proyecto si está ubicado en otra carpeta.

Ejemplo recomendado:

```powershell
Set-Location -Path "$env:USERPROFILE\Herd"
git clone <URL_DEL_REPOSITORIO> cepre-unu
cd cepre-unu
```

Si el proyecto ya existe en otra carpeta:

```powershell
cd C:\ruta\del\proyecto\cepre-unu
herd link cepre-unu
```

Resultado esperado:

- el proyecto debe quedar accesible como `http://cepre-unu.test`;
- si se desea HTTPS local, se puede asegurar el sitio.

## 6.5. Asegurar el sitio local con HTTPS

Por defecto Herd sirve sitios sobre HTTP. Si se requiere trabajar con HTTPS local:

```powershell
herd secure cepre-unu
```

Luego el sitio podrá abrirse como:

```text
https://cepre-unu.test
```

Esto es especialmente útil cuando:

- se prueban redirecciones seguras;
- se usan callbacks;
- se requiere simular un entorno más cercano a producción.

## 6.6. Instalar y habilitar MySQL desde Herd Pro

1. Abrir Herd.
2. Ir al panel de servicios.
3. Seleccionar MySQL.
4. Instalar la versión recomendada.
5. Activar `autostart` si se desea que arranque con Herd.

La documentación de Herd indica que el servicio MySQL puede tener un puerto distinto para coexistir con otras instalaciones del equipo. El ejemplo oficial muestra `3307` como puerto local de la instancia administrada por Herd.

## 6.7. Crear la base de datos local

Crear una base de datos llamada:

```sql
cepre_unu
```

Puede hacerse desde:

- TablePlus;
- AdminerEvo;
- o consola MySQL.

Ejemplo por consola:

```sql
CREATE DATABASE cepre_unu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 6.8. Clonar el proyecto e instalar dependencias

Dentro de la carpeta del proyecto:

```powershell
composer install
npm ci
```

`npm ci` instala las versiones exactas de `package-lock.json`. Antes, verificar la versión de Node con `node -v` (20.19+ o 22.12+).

Resultado esperado:

- se instalan dependencias PHP en `vendor/`;
- se instalan dependencias frontend en `node_modules/`.

## 6.9. Crear y configurar el archivo `.env`

Crear el entorno local a partir de la plantilla:

```powershell
Copy-Item .env.example .env
```

Editar `.env` con valores locales. Ejemplo recomendado para Herd Pro MySQL:

```env
APP_NAME="CEPRE UNU"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://cepre-unu.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=cepre_unu
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public

URL_API_RENIEC=
TOKEN_API_RENIEC=
RENIEC_ALLOW_INSECURE_SSL=true
```

Notas:

1. si Herd usa otro puerto, debe colocarse ese valor real;
2. `RENIEC_ALLOW_INSECURE_SSL=true` solo es aceptable en local si el entorno de prueba lo necesita;
3. para desarrollo local, `APP_DEBUG=true` es correcto.

## 6.10. Generar la clave de aplicación

```powershell
php artisan key:generate
```

## 6.11. Ejecutar migraciones

```powershell
php artisan migrate --force
```

## 6.12. Ejecutar seeders

### Carga institucional base

```powershell
php artisan db:seed --no-interaction
```

### Configuración académica inicial

Si se desea dejar un ciclo inicial listo para operar:

```powershell
php artisan db:seed --class=AcademicBootstrapSeeder --no-interaction
```

### Datos demo o temporales

Si se desea cargar datos de demostración:

```powershell
php artisan db:seed --class=DevelopmentDataSeeder --no-interaction
```

Advertencia:

- no usar `DevelopmentDataSeeder` en producción si no se desean datos demo.

## 6.13. Crear el enlace de almacenamiento público

El sistema usa archivos públicos para expedientes y otros recursos almacenados. Laravel recomienda crear el enlace:

```powershell
php artisan storage:link
```

Resultado esperado:

- `public/storage` debe apuntar a `storage/app/public`.

## 6.14. Compilar assets frontend

Para desarrollo:

```powershell
npm run dev
```

Para una compilación estática:

```powershell
npm run build
```

## 6.15. Levantar el proyecto en modo desarrollo

Si se desea usar el flujo de desarrollo completo definido por Composer:

```powershell
composer run dev
```

Este flujo intenta iniciar:

- servidor Laravel;
- cola;
- logs con Pail;
- Vite.

Sin embargo, si el proyecto ya está siendo servido por Herd mediante Nginx local, normalmente bastará con:

1. dejar Herd activo;
2. ejecutar `npm run dev` si se trabajará con hot reload.

## 6.16. Instalación automatizada con scripts y uso en red local

El repositorio incluye scripts para Windows que automatizan los pasos 6.9 a 6.14 y permiten usar el sistema desde otros equipos de la red local, accediendo por la IP estática del equipo servidor.

| Archivo | Uso |
|---|---|
| `instalar-entorno.bat` | Instala todo y crea la base de datos limpia. **Se ejecuta una sola vez.** |
| `iniciar-red-local.bat` | Levanta el sistema en `http://IP:PUERTO`. **Se ejecuta cada vez que se quiera usar.** |
| `actualizar-sistema.bat` | Actualiza a una nueva versión **sin borrar datos** (ver 6.16.7). |
| `.env.red-local.example` | Plantilla del `.env` para el equipo servidor. |
| `instalar-entorno.ps1` / `iniciar-red-local.ps1` / `actualizar-sistema.ps1` | Lógica de los scripts; los `.bat` los llaman. Ver la ayuda con `Get-Help .\iniciar-red-local.ps1 -Full`. |

### 6.16.1. Requisitos previos

1. Laravel Herd instalado (provee PHP, Composer y Node.js), con **PHP 8.4 o superior** seleccionado y las extensiones `gd`, `zip`, `mbstring`, `dom`, `fileinfo` y `pdo_mysql` activas, y **Node.js 20.19+ o 22.12+** (si el de Herd es más antiguo, instalar Node.js 22 LTS). Los scripts verifican PHP, las extensiones y Node.
2. MySQL en funcionamiento: Herd Pro, una instalación aparte o el contenedor Docker del proyecto (ver 6.16.9).
3. Git instalado.

### 6.16.2. Paso 1: descargar el proyecto

```powershell
git clone https://github.com/soujamt/cepre-unu.git
cd cepre-unu
```

Se debe usar la rama `main`, que contiene la versión estable.

### 6.16.3. Paso 2: instalar el entorno con la base de datos limpia

1. Hacer doble clic en `instalar-entorno.bat`.
2. Si no existe `.env`, el script lo crea desde `.env.red-local.example` y se detiene para que se revisen los datos de MySQL (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). Guardar el archivo y presionar Enter.
3. Escribir el nombre de la base de datos cuando el script lo pida, para confirmar.

El script:

- instala las dependencias PHP (sin las de desarrollo cuando `APP_ENV=production`);
- genera `APP_KEY`;
- crea la base de datos si no existe;
- **borra y recrea todas las tablas** y carga los catálogos;
- crea `public/storage`;
- instala las dependencias JS y compila los assets.

La base queda con:

- seguridad: permisos, rol `ADMINISTRADOR` y usuario `superadmin`;
- mantenedores: carreras, sedes, modalidades, turnos y conceptos de pago;
- catálogos generales: ubigeo, países, nacionalidades, colegios, tipos de documento, estados civiles, lenguas, identidades étnicas y discapacidades.

La base queda **sin** procesos, ofertas por proceso, aulas por proceso, reglas de pago, inscripciones ni importaciones del banco. Esa configuración se realiza desde el sistema, siguiendo el orden de `FLUJO_PROCESOS_CEPRE.md`.

Las aulas tampoco se cargan, porque deben registrarse las aulas reales en `Mantenedores > Aulas`. Para pruebas, se pueden agregar 20 aulas genéricas ejecutando desde una consola:

```powershell
.\instalar-entorno.bat -ConAulasDeEjemplo
```

> **Advertencia:** `instalar-entorno` borra todos los datos de la base configurada. No debe usarse para actualizar un sistema que ya tiene información (ver 6.16.7).

### 6.16.4. Paso 3: fijar la IP del equipo servidor

Los demás equipos acceden por la IP del servidor, por lo que esta no debe cambiar. Hay dos opciones:

1. **IP estática en Windows:** `Configuración > Red e Internet > Ethernet (o Wi-Fi) > Asignación de IP > Editar > Manual`, y registrar dirección IPv4, máscara, puerta de enlace y DNS.
2. **Reserva DHCP en el router:** asignar siempre la misma IP a la dirección MAC del servidor.

También se debe verificar que la red esté marcada como **Privada** (`Configuración > Red e Internet > Propiedades de la red`). En una red Pública, Windows bloquea las conexiones entrantes.

### 6.16.5. Paso 4: configurar e iniciar el sistema en la red local

1. **La primera vez**, hacer clic derecho sobre `iniciar-red-local.bat` y elegir `Ejecutar como administrador`, para que se cree la regla del firewall. Las siguientes veces basta con doble clic. El archivo no se edita.
2. La primera vez, el script muestra las IP del equipo y pregunta cuál usar (con `Enter` acepta la que propone). La guarda en el `.env` de este equipo junto con el puerto (8000 si no se indica otro):

   ```env
   RED_LOCAL_IP=192.168.1.50
   RED_LOCAL_PUERTO=8000
   ```

   Las siguientes veces usa esos valores sin preguntar. Como el `.env` no es parte del repositorio, cada equipo conserva su IP y su puerto, y `git pull` no los cambia.
3. Para cambiarlos, editar esas dos líneas del `.env`, o ejecutar en una consola, dentro de la carpeta del proyecto, `iniciar-red-local.bat -Ip 192.168.1.60 -Puerto 8080` (los valores nuevos quedan guardados). Si la IP guardada ya no es del equipo (por ejemplo, porque el router le dio otra), el script lo avisa y pregunta cuál usar.

El script:

- toma la IP y el puerto del `.env`, verifica que la IP pertenezca al equipo y avisa si es asignada por DHCP o si la red es Pública;
- escribe `APP_URL=http://IP:PUERTO` en el `.env` (necesario para que funcionen el QR del carnet y los enlaces de la ficha y el carnet del portal del postulante);
- compila los assets si faltan o si algún archivo del frontend, de las rutas o de los controladores es más nuevo que la última compilación (por ejemplo, después de un `git pull`), y elimina `public/hot`;
- regenera las cachés de Laravel;
- crea la regla de firewall `CEPRE UNU (TCP PUERTO)` para redes Privadas y de Dominio;
- inicia el servidor.

Desde cualquier equipo de la red se ingresa a `http://IP:PUERTO`, por ejemplo `http://192.168.1.50:8000`.

### 6.16.6. Uso diario

1. Encender el equipo servidor y verificar que MySQL esté activo.
2. Hacer doble clic en `iniciar-red-local.bat`.
3. Mantener abierta la ventana mientras se use el sistema. Al cerrarla, o con `Ctrl+C`, el sistema deja de estar disponible.

### 6.16.7. Actualizar a una nueva versión

Para actualizar **sin perder datos** no se usa `instalar-entorno`, que borra la base.

1. Cerrar la ventana de `iniciar-red-local` para detener el sistema.
2. Bajar los cambios. En una consola, dentro de la carpeta del proyecto:

   ```powershell
   git pull origin main
   ```

3. Hacer doble clic en `actualizar-sistema.bat`. El script:
   - verifica PHP 8.4 o superior, sus extensiones y la versión de Node.js;
   - respalda la base en `storage\app\respaldos` si `mysqldump` está en el PATH; si no, pide confirmar que ya se respaldó;
   - instala las dependencias PHP;
   - aplica solo las migraciones nuevas (`migrate --force`);
   - cierra los procesos de Node del proyecto (por ejemplo, un `npm run dev` olvidado), reinstala las dependencias JS (con un reintento si falla) y compila los assets;
   - limpia las cachés de Laravel.
4. Iniciar el sistema con `iniciar-red-local.bat`.
5. Entrar al sistema: aparece el aviso `Novedades de la versión ...` con lo que cambió. Cada usuario lo ve una vez, la primera vez que entra después de la actualización, y lo puede volver a consultar con el número de versión del menú lateral.

**Registrar las novedades de una versión (desarrollo).** Antes de subir una actualización a `main`, agregar sus cambios **al inicio** de `config/novedades.php`: número de versión, fecha, título y, por cada cambio, el módulo, la descripción, los pasos de uso, la ruta de la pantalla y el permiso que la abre. La primera versión de la lista es la versión que muestra el sistema. Cada cambio puede llevar además una `captura`: una imagen en `public/assets/novedades/<versión>/`, tomada con datos de prueba (nunca con datos reales de postulantes), y las marcas numeradas que señalan dónde se hace cada paso (`paso`, y la posición `x`, `y` en % de la imagen). La prueba `tests/Feature/Novedades/NovedadesTest.php` comprueba que cada ruta del archivo exista, que cada captura exista y que sus marcas apunten a pasos reales.

Desde la versión 1.8.6, la IP y el puerto de cada equipo están en su `.env` (ver 6.16.5), así que no hace falta `git stash` antes de `git pull`. En las versiones anteriores estaban en `iniciar-red-local.bat`; para pasar a la 1.8.6 ver 6.16.20.

### 6.16.8. Limitaciones y problemas frecuentes

`iniciar-red-local` usa el servidor integrado de PHP (`php artisan serve`), que en Windows atiende una petición a la vez. Es adecuado para pocos usuarios simultáneos, por ejemplo 3 a 5 gestores. Para más usuarios se recomienda un servidor web como Nginx (ver secciones 9 y 10).

| Problema | Causa probable | Solución |
|---|---|---|
| Los otros equipos no cargan la página | Firewall o red Pública | Ejecutar el `.bat` como administrador una vez y marcar la red como Privada. |
| El script avisa que la IP no pertenece al equipo | La IP del `.bat` no coincide con la del adaptador | Corregir `IP` en el `.bat` o fijar la IP del equipo (6.16.4). |
| La página carga sin estilos o en blanco | Assets no compilados, compilados con una versión anterior o existe `public/hot` | Ejecutar `.\iniciar-red-local.bat -Compilar`. |
| `Unable to locate file in Vite manifest` | La compilación es de una versión anterior | Ejecutar `actualizar-sistema.bat` o `.\iniciar-red-local.bat -Compilar`. |
| `npm ci` falla con `EPERM: operation not permitted, unlink ...node_modules\...` (por ejemplo `lightningcss.win32-x64-msvc.node`) | Un programa tiene abierto un archivo de `node_modules`: un `npm run dev` olvidado, VS Code u otro editor con el proyecto abierto, o el antivirus | El script ya cierra los procesos de Node del proyecto y reintenta. Si sigue: cerrar VS Code, las consolas con `npm run dev` y la ventana de `iniciar-red-local`, y volver a ejecutar `actualizar-sistema.bat`. Si persiste, reiniciar la PC y ejecutarlo antes de abrir otros programas. No iniciar el sistema hasta que termine: las migraciones ya se aplicaron, pero faltan los assets. |
| La compilación falla con `Could not load resources/js/routes/...` | Caché de rutas de una versión anterior | Los scripts ya limpian las cachés antes de compilar; si se compila a mano, ejecutar antes `php artisan optimize:clear`. |
| `Se requiere Node.js 20.19+ o 22.12+` | Node.js antiguo | Instalar Node.js 22 LTS, cerrar y volver a abrir la consola, y repetir. |
| Error 500 al ingresar | MySQL detenido o datos `DB_*` incorrectos | Iniciar MySQL y revisar el `.env`. Ver `storage/logs`. |
| El QR del carnet o los enlaces de la ficha no abren | `APP_URL` con otra IP | Volver a ejecutar `iniciar-red-local.bat` con la IP correcta. |
| Los scripts no se ejecutan | Política de ejecución de PowerShell | Usar siempre los `.bat`, que ya la omiten para estos scripts. |

### 6.16.9. MySQL con Docker (opcional)

Si no se cuenta con MySQL, la carpeta `docker/` incluye un contenedor MySQL 8.4 ya configurado (utf8mb4, zona horaria `America/Lima`). Requiere Docker Desktop.

1. En la carpeta `docker/`, copiar la plantilla y cambiar las contraseñas:

   ```powershell
   cd docker
   copy .env.example .env
   notepad .env
   ```

2. Levantar el contenedor y verificar que figure como `healthy`:

   ```powershell
   docker compose up -d
   docker compose ps
   ```

3. En el `.env` de Laravel (raíz del proyecto), usar los mismos valores de `docker/.env`: `DB_PORT` = `MYSQL_PORT`, `DB_DATABASE` = `MYSQL_DATABASE`, `DB_USERNAME` = `MYSQL_USER` y `DB_PASSWORD` = `MYSQL_PASSWORD`. Por ejemplo:

   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=unu_db_cepre
   DB_USERNAME=cepre_unu
   DB_PASSWORD=la_clave_de_MYSQL_PASSWORD
   ```

4. Continuar con `instalar-entorno.bat` (6.16.3).

Notas:

- Si el puerto 3306 ya está ocupado por otro MySQL, cambiar `MYSQL_PORT` (por ejemplo a `3307`) y usar el mismo valor en `DB_PORT`.
- MySQL solo escucha en `127.0.0.1`: los demás equipos acceden al sistema web, no a la base de datos.
- El contenedor se reinicia solo al encender el equipo, siempre que Docker Desktop esté configurado para iniciar con Windows.
- Los datos se guardan en el volumen `cepre-unu-mysql-data`. `docker compose down` los conserva; **`docker compose down -v` los elimina**.

### 6.16.10. Actualizar a la versión con React (noviembre 2026)

Esta versión cambia el frontend completo (de Livewire a React) y agrega una migración (`CASTELLANO` como lengua materna). Los pasos son los de 6.16.7, con estos cuidados:

1. Verificar Node.js antes de empezar: `node -v` debe mostrar 20.19+ o 22.12+. Si no, instalar Node.js 22 LTS y volver a abrir la consola.
2. **Respaldar la base** (lo hace `actualizar-sistema.bat` si encuentra `mysqldump`); la migración modifica una columna de `tbl_persona`.
3. Cerrar `iniciar-red-local`, ejecutar `git pull origin main` y luego `actualizar-sistema.bat`. La primera vez tarda más, porque reinstala todas las dependencias JS y compila React.
4. Si el paso anterior falla, **no** iniciar el sistema: revisar el mensaje (ver la tabla de 6.16.8).
5. Iniciar con `iniciar-red-local.bat` y, en los equipos de la red, recargar la página con `Ctrl + F5` la primera vez.
6. Hacer una inscripción de prueba completa: pago, asistente, ficha y carnet.

### 6.16.11. Sincronización con el Drive (hojas DATA y PAGOS y fotos)

> La guía completa, paso a paso y con la solución de problemas, está en **`CONFIGURACION_DRIVE_CEPRE.md`**. Esta sección es el resumen.

Como el sistema funciona solo en la red local, los alumnos consultan su aula desde el Drive de **CEPRE UNU virtual** con el buscador de estudiantes. El sistema mantiene al día, con la estructura de carpetas que ya usa el CEPRE dentro de `PROCESOS`:

| Dónde | Contenido |
|---|---|
| `PROCESOS/2027-III/MATRÍCULA/DATA_2027-III/DATA CEPRE-UNU 2027-III`, pestaña `DATA` | Una fila por inscripción no anulada, reconocida por el DNI: datos del formato CEPRE, contacto de emergencia, modalidad, sede, proceso, carrera, turno, ubicación y aula, pago, estado y `FOTO`. Las columnas de la asistencia (`EST_ASIST`, `URL_ASIST`, `URL_QR`) se conservan y el script completa los enlaces de los alumnos nuevos |
| `PROCESOS/2027-III/MATRÍCULA/PAGOS_2027-III/PAGOS 2027-III`, pestaña `PAGOS` | Pagos usados en el proceso y pagos libres posteriores al proceso anterior; `ESTADO` 0 libre o 1 registrado |
| `PROCESOS/2027-III/MATRÍCULA/FOTOS_2027-III/{DNI}.jpg` | Las fotos de los alumnos, compartidas con enlace para el buscador |

El nombre del periodo es el del proceso (por ejemplo `2027-III`). Las carpetas y hojas que ya existen se reutilizan y conservan su enlace; las que faltan se crean. Las carpetas de asistencia y convenios no se tocan.

**Configuración (una sola vez):**

1. Entrar a <https://script.google.com> con la cuenta de CEPRE UNU virtual y crear un proyecto nuevo, por ejemplo *Sincronización CEPRE*.
2. Pegar el contenido de `resources/drive/SincronizarCepre.gs` (está en la carpeta del proyecto).
3. En el script, completar:
   - `TOKEN`: una clave larga inventada para este fin (por ejemplo, 40 letras y números al azar);
   - `CARPETA_ID`: el identificador de la carpeta `PROCESOS`. Es la parte de su dirección que va después de `/folders/`.
4. `Implementar` → `Nueva implementación` → tipo **Aplicación web**. *Ejecutar como:* **Yo**. *Quién tiene acceso:* **Cualquier usuario**. Autorizar los permisos que pide Google.
5. Copiar la **URL de la aplicación web** (termina en `/exec`). Al abrirla en el navegador debe mostrar `{"ok":true,...}`.
6. En el `.env` de la PC servidor agregar:

   ```env
   DRIVE_SYNC_URL=https://script.google.com/macros/s/.../exec
   DRIVE_SYNC_TOKEN=la-misma-clave-del-script
   ```

7. Con el sistema detenido, revisar en una consola dentro de la carpeta del proyecto qué cambiaría en el Drive (no escribe nada) y luego sincronizar:

   ```bat
   php artisan config:clear
   php artisan cepre:sincronizar-drive --vista-previa
   php artisan cepre:sincronizar-drive --fotos=2000
   ```

   La vista previa lista las filas que se quitarían, las celdas que cambiarían en cada columna (y cuántas quedarían vacías) y las fotos por subir.

   Debe mostrar cuántas filas se enviaron a cada hoja y cuántas fotos se subieron. Con `--proceso=ID` se sincroniza otro proceso. Sin `--fotos`, cada sincronización sube hasta 60 fotos (15 con el botón `Drive`).

**Funcionamiento diario:**

- `iniciar-red-local.bat` abre una ventana minimizada con `php artisan schedule:work`. Mientras esté abierta, la sincronización se hace sola **cada 10 minutos**. Se cierra al detener el servidor con `Ctrl + C`; si se cierra la ventana principal con la X, cierre también esa ventana.
- En **Inscripciones**, el botón **Drive** sincroniza al momento el proceso filtrado. Al pasar el mouse muestra la última sincronización. Solo aparece si el `.env` tiene las dos variables y el usuario tiene el permiso de exportar.
- La PC servidor necesita internet. Sin conexión, el botón avisa del error y el sistema sigue funcionando en la red local con normalidad.

**Precauciones:**

- En `DATA`, las columnas del sistema se reescriben en cada sincronización: los datos de los alumnos se corrigen en el sistema. Las demás columnas se conservan en la fila de cada DNI. `PAGOS` se reescribe completa. Para cálculos o notas, use otra pestaña del mismo archivo.
- Antes de la primera sincronización, haga una copia de la hoja `DATA` del proceso actual (ver `CONFIGURACION_DRIVE_CEPRE.md`, 5).
- Si cambia el código del script, publíquelo con `Implementar` → `Gestionar implementaciones` → editar → **Nueva versión**, para que la URL no cambie.
- Guarde el `TOKEN` como una contraseña: quien lo tenga puede escribir en esas hojas.

### 6.16.12. Documentos de exonerados y becas (constancias y resoluciones)

El asistente pide subir escaneada la constancia de parentesco (Parentesco UNU, S/ 0) y la resolución de las becas. Se guardan en la PC servidor, no en internet:

- **Carpeta:** `storage\app\private\beneficios\{proceso}\`, por ejemplo `beneficios\2026-I\2610025-108.pdf` (código de inscripción y obligación). Es privada: solo se abre desde el detalle de la inscripción, con sesión iniciada.
- **Respaldo:** `actualizar-sistema.bat` respalda la base, pero no estos archivos. Incluya la carpeta `storage\app\private` (fotos y documentos) en la copia de seguridad periódica.
- **Tamaño:** se aceptan PDF, JPG o PNG de hasta 5 MB. PHP debe permitirlo: `upload_max_filesize` de 6M o más y `post_max_size` de 8M o más. Para verlo: `php -i | findstr /i "upload_max_filesize post_max_size"`. Si es menor (por ejemplo, 2M), súbalo en la configuración de PHP de Herd o en su `php.ini` y reinicie `iniciar-red-local`. Si el límite es bajo, al subir aparece `El documento no se pudo subir: puede pesar más de lo que permite el servidor.`
- **Limpieza:** los documentos subidos en asistentes que no se terminaron se borran una vez al día. Lo hace `php artisan schedule:work`, que abre `iniciar-red-local` (ver 6.16.11).

### 6.16.13. Limpiar los datos antes del proceso real

Después de las pruebas, el comando `cepre:limpiar-datos` deja el sistema listo para empezar el proceso real.

**Qué borra:** inscripciones (con sus obligaciones, pagos asociados e historial de cambios), pagos del TXT y manuales, importaciones TXT, postulantes, y sus fotos y documentos escaneados. Con `--procesos` borra además los procesos con su oferta, modalidades, aulas por proceso, reglas de pago y códigos de Admisión. Las filas se borran de verdad, así que el código de inscripción del nuevo proceso empieza en 0001.

**Qué conserva:** usuarios, roles y permisos; sedes, carreras, modalidades, turnos, aulas, colegios y conceptos de pago; y la configuración del carnet.

1. Cerrar la ventana de `iniciar-red-local`: nadie debe estar usando el sistema. MySQL sigue encendido.
2. En una consola, dentro de la carpeta del proyecto:

   ```powershell
   php artisan cepre:limpiar-datos --procesos
   ```

   Sin `--procesos` se conservan los procesos y su configuración.
3. Revisar la tabla con lo que se va a borrar y escribir `BORRAR` para continuar. Cualquier otra respuesta cancela sin tocar nada.
4. El comando deja todo en `storage\app\private\respaldos\limpieza-AAAAMMDD-HHMMSS\`:
   - `datos-borrados.sql`: las filas borradas, siempre;
   - la base completa (`<base>.sql`), si `mysqldump` está en el PATH; si no, pregunta si continuar solo con las filas borradas;
   - las carpetas `fotos` y `beneficios`, que se mueven ahí en lugar de eliminarse.
5. Iniciar con `iniciar-red-local.bat` y, con `--procesos`, crear el proceso real en **Configuración académica › Procesos** y configurar su oferta, aulas por proceso y reglas de pago (Parentesco UNU con `N° DE CONSTANCIA`).
6. Si el comando avisa que el carnet tiene el director ficticio de los datos de prueba, cambiarlo en **Configuración académica › Carnet**. Si se sincronizaba con el Drive, borrar allí las hojas de los procesos anteriores.

Para deshacer la limpieza: importar `datos-borrados.sql` (o la base completa) en MySQL y devolver las carpetas `fotos` y `beneficios` a `storage\app\private`.

### 6.16.14. Actualizar a la versión 1.8: sedes, filiales y convenios (diciembre 2026)

La versión 1.8 da a cada sede o filial sus aulas, sus turnos y su número de registro, y agrega los convenios con municipalidades. No trae dependencias nuevas ni cambia los scripts de Windows: se actualiza como indica 6.16.7, pero **antes de volver a inscribir** hay que revisar las sedes y las aulas.

**Actualizar**

1. Avisar que nadie inscriba mientras dura la actualización (unos 10 minutos). Cerrar la ventana de `iniciar-red-local` y, si está abierto con el proyecto, VS Code.
2. En una consola, dentro de la carpeta del proyecto:

   ```powershell
   git stash
   git pull origin main
   git stash pop
   ```

   `git stash` guarda los cambios locales de `iniciar-red-local` (la IP y el puerto). La 1.8 no toca ese archivo, así que `git stash pop` los recupera sin conflictos.
3. Hacer doble clic en `actualizar-sistema.bat`. Además de respaldar la base, aplica tres migraciones:
   - `tbl_sede` recibe el número de dos dígitos para el registro (`numero_sed`), asignado según el orden en que se crearon las sedes, y el tipo (`tipo_sed`: SEDE, FILIAL o CONVENIO). Las sedes cuyo nombre empieza con `FILIAL` quedan como FILIAL;
   - `tbl_aula` recibe su sede (`id_sede`): las aulas que ya existían pasan a la sede con número 01;
   - se crean la tabla `tbl_proceso_convenio` (convenios de cada proceso) y el permiso `CONVENIOS`.

   Si falla, **no** iniciar el sistema: revisar el mensaje con la tabla de 6.16.8 y, si hace falta, restaurar el respaldo.
4. Iniciar con `iniciar-red-local.bat`. El número de versión del menú lateral debe decir `v1.8`.

**Revisar antes de inscribir** (con un usuario administrador)

1. **Mantenedores › Sedes:** la columna `N° reg.` debe mostrar 01 para la sede central (Callería) y 02 para la filial Aguaytía, cada una con su tipo. Si el orden quedó al revés, corregirlo antes de inscribir: ese número forma parte del N° de registro (`{AA}{P}{SS}{NNNN}`; por ejemplo, `262010001` es del 2026-II, de la sede 01 y el primero).
2. **Mantenedores › Aulas:** todas las aulas existentes quedaron en la sede 01. Si alguna es de la filial, editarla y cambiarle la sede. Registrar las aulas de la filial que falten.
3. **Configuración académica › Aulas por proceso:** asignar las aulas de la filial a sus turnos. **Una sede sin aulas habilitadas en el proceso no ofrece turnos**, y no se puede inscribir en ella. **Oferta del proceso** muestra los turnos de cada sede con sus aulas y cupos.
4. **Seguridad › Roles:** el rol ADMINISTRADOR ya ve **Configuración académica › Convenios**. A los demás roles que lo necesiten, marcarles el permiso `CONVENIOS` en `Permisos del rol`.
5. **Convenios**, solo cuando haya uno firmado: crear la municipalidad en Sedes con el tipo `Convenio`, registrarle sus aulas y asignarlas a sus turnos, marcar sus carreras en la Oferta del proceso (modalidad ordinario) y crear el convenio del proceso en **Convenios**, con su N° y su cupo. El paso a paso está en el manual de usuario (13.7 y 16.3.6).

**Qué cambia para el personal**

- La primera vez que cada usuario entra, ve el aviso de la 1.8, con una captura de cada cambio.
- Las inscripciones ya registradas conservan su número; las nuevas llevan el número de su sede.
- La lista de estudiantes por aula y por turno se descarga en Excel (antes en PDF).
- Al leer el QR del carnet, la verificación muestra la modalidad de pago y el monto pagado.

### 6.16.15. Actualizar a la versión 1.8.1: colegios, DNI de los pagos y permisos (diciembre 2026)

La 1.8.1 actualiza la lista de distritos con la oficial del RENIEC, reemplaza el catálogo de colegios por el de códigos modulares que entregó el CEPRE, permite corregir el DNI de un pago del TXT cuando el alumno pagó con un DNI equivocado o con el de un familiar (ver el manual de usuario, 15.6), corrige un error de los permisos y protege los permisos del sistema. También agrega el comando `cepre:revisar-permisos` para revisarlos y repararlos (paso 4). Además corrige dos errores del asistente de inscripción: con una regla de pago sin `Vigente hasta`, al registrar salía el aviso «La regla de pago seleccionada ya no se encuentra vigente para esta inscripción», y la foto del postulante se veía estirada en la revisión.

En las versiones anteriores, editar un permiso en `Seguridad › Permisos` le cambiaba la clave según el nombre: `PAGOS` pasaba de `pago` a `pagos`. El sistema da los accesos por la clave, así que los roles con ese permiso dejaban de ver el módulo. Solo el ADMINISTRADOR lo seguía viendo, porque tiene acceso total. La 1.8.1 ya no cambia la clave al editar y repara los permisos afectados.

1. Actualizar como en 6.16.14, pasos 1 a 4: `git stash`, `git pull origin main`, `git stash pop`, `actualizar-sistema.bat` e `iniciar-red-local.bat`. La actualización aplica cuatro migraciones:
   - la lista de distritos se actualiza con la de `database/seeders/data/ubigeos.json`, que es la oficial del RENIEC: sale de sus datos abiertos de población identificada con DNI, a septiembre de 2026. Se agregan 18 distritos que faltaban y se corrigen 6 nombres. Boquerón estaba con el código de Huipoca (250207): pasa a 250206, y quien lo eligió pasa con él. Los códigos antiguos, de cuando algunas provincias no existían, se eliminan, salvo los que ya usa alguna persona, colegio o sede, que quedan deshabilitados. Corre antes que la de colegios, que usa los distritos nuevos;
   - el catálogo de colegios se reemplaza por el de `database/seeders/data/colegios.json` (26 725 colegios). El catálogo anterior usaba los ubigeos del INEI, pero la tabla de ubigeos del sistema es del RENIEC: muchos colegios aparecían en otro distrito y faltaban los de varios distritos. Cada colegio conserva su código (el código modular), así que las inscripciones que ya lo usan muestran los datos nuevos. Los que no están en el archivo se eliminan, salvo los que ya usa alguna inscripción, que quedan deshabilitados. `tbl_colegio` recibe también el nivel (`nivel_col`). Tarda unos segundos;
   - `tbl_importacion_banco_detalle` recibe `numero_documento_banco_ibd`, donde se guarda el DNI con que llegó el pago del banco cuando se corrige;
   - los permisos del sistema que perdieron su clave la recuperan. Se corrigen las mismas filas, así que los roles conservan las acciones que ya tenían marcadas.
2. El menú lateral debe decir `v1.8.1`. En `Mantenedores › Colegios` deben aparecer 26 725 colegios habilitados, cada uno con su nivel debajo del nombre. Al buscar el código `0666388` debe aparecer ELIAS AGUIRRE en `UCAYALI / PADRE ABAD / HUIPOCA`.
3. En `Seguridad › Permisos`, debajo del nombre de cada permiso, la clave debe ser la original: `pago`, `inscripcion`, `reporte_inscripcion`, etc., y no `pagos` o `inscripciones`. Los permisos que usa el sistema llevan la marca `Del sistema`: desde esta versión no se pueden deshabilitar ni eliminar, y no se les pueden quitar sus acciones.
4. Revisar los permisos del sistema. En una consola, dentro de la carpeta del proyecto:

   ```powershell
   php artisan cepre:revisar-permisos
   ```

   El comando no cambia nada: muestra cada permiso del sistema con su estado (`Bien` o el problema que tiene) y los roles que lo tienen, además del ADMINISTRADOR. Si hay permisos creados a mano, también los lista: el sistema no los usa, así que no dan acceso a ningún módulo. Si algún permiso tiene problemas (deshabilitado, eliminado, con otra clave o sin alguna acción), corregirlos con:

   ```powershell
   php artisan cepre:revisar-permisos --reparar
   ```

   La reparación habilita y completa los permisos del sistema sin quitar ni agregar accesos a ningún rol. Si un rol necesita un módulo que aparece con `Ninguno`, se le da en `Seguridad › Roles › Permisos del rol`.
5. Entrar con el usuario afectado: ya debe ver `Pagos` en el menú.

### 6.16.16. Actualizar a la versión 1.8.2: APTO con el pago completo, carnet y ficha (diciembre 2026)

La 1.8.2 cambia cuándo una inscripción es `APTO`: solo con el pago completo. Con la primera cuota el alumno se inscribe, pero queda `NO APTO` hasta completar el pago. Trae una migración que pasa a `NO APTO` las inscripciones que estaban `APTO` con la segunda cuota pendiente; `actualizar-sistema.bat` la ejecuta después de respaldar la base. También corrige el carnet: cuando la carrera tenía un nombre largo, como CIENCIAS DE LA COMUNICACIÓN, el texto llegaba hasta la foto. Ahora los datos largos pasan a la línea siguiente, y la foto del carnet y la de la ficha de matrícula llevan un marco y se imprimen con la proporción con que se guardaron (3:4). No cambia los scripts de Windows.

1. Actualizar como en 6.16.14, pasos 1 a 4: `git stash`, `git pull origin main`, `git stash pop`, `actualizar-sistema.bat` e `iniciar-red-local.bat`. La salida de `actualizar-sistema.bat` debe mostrar la migración `dejar_no_apto_las_inscripciones_con_saldo` con `DONE`.
2. El menú lateral debe decir `v1.8.2`.
3. En `Inscripciones`, las que tienen el pago `PARCIAL` deben figurar como `NO APTO`, y las de pago `PAGADO` como `APTO`.
4. Descargar el carnet de un alumno `APTO` con una carrera de nombre largo, por ejemplo de Educación Secundaria: la carrera debe ocupar varias líneas sin tocar la foto, y la foto debe tener un marco verde. En la ficha de matrícula, la foto debe tener un marco negro.

### 6.16.17. Actualizar a la versión 1.8.3: carnet con la primera cuota y a la medida de la mica (diciembre 2026)

En la 1.8.2, el alumno `NO APTO` no tenía carnet, así que quien pagaba solo la primera cuota terminaba de inscribirse sin poder imprimirlo. La 1.8.3 se lo devuelve: tiene carnet la inscripción `APTO` y la `NO APTO` que ya pagó la primera cuota; no lo tienen las anuladas, las que están en revisión ni las que aún no registran su pago. Al leer el QR de un alumno que debe parte del pago, la verificación dice `NO APTO · PAGO INCOMPLETO`, en amarillo, y cuánto le falta; cuando completa el pago, el mismo carnet sale `CARNET VÁLIDO`. El enlace del aula virtual sigue siendo solo para los `APTO`. Además, el carnet mide 18,62 × 6,2 cm (antes 19,7 × 5,45 cm), para que entre en la mica. No trae migraciones ni cambia los scripts de Windows.

1. Actualizar como en 6.16.14, pasos 1 a 4: `git stash`, `git pull origin main`, `git stash pop`, `actualizar-sistema.bat` e `iniciar-red-local.bat`. `actualizar-sistema.bat` debe decir que no hay migraciones pendientes (`Nothing to migrate`).
2. El menú lateral debe decir `v1.8.3`.
3. En `Inscripciones`, filtrar por `NO APTO` y abrir una inscripción con pago `PARCIAL`: el detalle debe mostrar el botón `Carnet`, y el menú de la fila, `Carnet (PDF)`.
4. Leer con el celular el QR de ese carnet: debe decir `NO APTO · PAGO INCOMPLETO`, en amarillo, con lo que falta pagar. El QR de un alumno `APTO` debe decir `CARNET VÁLIDO`, en verde.
5. Imprimir un carnet con la escala `Tamaño real` o 100 % (no `Ajustar a la página`) y medirlo por el borde exterior verde: 18,62 × 6,2 cm. Debe entrar en la mica.

### 6.16.18. Actualizar a la versión 1.8.4: año de egreso al editar y aula en el QR (diciembre 2026)

La 1.8.4 permite corregir el año de egreso en `Editar postulación`: el sistema propone la modalidad que corresponde y la carrera pasa a ser la de esa modalidad, sin cobrar la corrección (ni la nueva carrera, si la nueva modalidad no ofrecía la anterior en su sede). Además, la página del QR del carnet muestra la foto del estudiante y, al final, su aula con el turno. No trae migraciones ni cambia los scripts de Windows.

1. Actualizar como en 6.16.14, pasos 1 a 4: `git stash`, `git pull origin main`, `git stash pop`, `actualizar-sistema.bat` e `iniciar-red-local.bat`. `actualizar-sistema.bat` debe decir que no hay migraciones pendientes (`Nothing to migrate`).
2. El menú lateral debe decir `v1.8.4`.
3. En `Inscripciones`, abrir `Editar postulación` de una inscripción: arriba deben aparecer `Año de egreso` y `Modalidad`. Al cambiar el año, la modalidad propuesta debe cambiar sola (no hace falta guardar para probarlo; seleccionar `Cancelar`).
4. Leer con el celular el QR de un carnet: arriba debe salir la foto del estudiante y, al final, `Aula y turno` con su aula y el turno.

### 6.16.19. Actualizar a la versión 1.8.5: ubicación de los pagos del TXT y Drive del CEPRE (diciembre 2026)

La 1.8.5 registra la ubicación (la cuenta recaudadora) en los pagos que llegan en el TXT del banco, para que la ficha de matrícula la imprima, y permite cambiarla desde el sistema. Además, la sincronización con el Drive escribe en las carpetas que ya usa el CEPRE, conserva las columnas de la asistencia y sube las fotos. Trae una migración que completa con `RECAUDACIÓN BBVA N° 13248` los pagos del TXT que se importaron sin ubicación. No cambia los scripts de Windows.

1. Actualizar como en 6.16.14, pasos 1 a 4: `git stash`, `git pull origin main`, `git stash pop`, `actualizar-sistema.bat` e `iniciar-red-local.bat`. `actualizar-sistema.bat` debe ejecutar la migración `completar_ubicacion_de_pagos_del_txt`.
2. El menú lateral debe decir `v1.8.5`.
3. En `Inscripciones > Pagos`, la columna `Ubicación` de los pagos del TXT debe decir `RECAUDACIÓN BBVA N° 13248`, y la ficha de matrícula de un alumno que pagó por el banco debe mostrarla en su tabla de pagos.
4. En `Importaciones TXT`, `Ubicación del TXT` debe mostrar `RECAUDACIÓN BBVA N° 13248`. No hace falta guardar; seleccionar `Cancelar`.
5. La migración `agregar_numero_de_registro_drive_a_inscripciones` numera las inscripciones de cada proceso (1, 2, 3… por orden de registro, sin las anuladas). Ese N° registro Drive se ve en el detalle de la inscripción.
6. La 1.8.5 también adapta la sincronización con el Drive a las carpetas del CEPRE (`PROCESOS/{proceso}/MATRÍCULA/…`), sube las fotos y agrega la vista previa (`php artisan cepre:sincronizar-drive --vista-previa`). Para activarla, seguir `CONFIGURACION_DRIVE_CEPRE.md` desde el paso 1: el script de Google es nuevo y `CARPETA_ID` debe ser la carpeta `PROCESOS`.

### 6.16.20. Actualizar a la versión 1.8.6: corregir los datos personales y el DNI, e IP en el .env (diciembre 2026)

La 1.8.6 permite corregir los datos personales de una inscripción registrada (nombres, DNI, nacimiento, contacto y perfil) con `Corregir datos` en su detalle; la corrección y su motivo quedan en el historial. Si se corrige el DNI, la foto pasa al documento nuevo y la sincronización mueve la fila del alumno en la hoja `DATA`, con su asistencia, y renombra su foto en el Drive. Además, en la hoja `PAGOS` del Drive, `N° REG.` pasa a ser el N° registro Drive del alumno (el `NRO_REG` de `DATA`) en vez del código de inscripción. No trae migraciones. Cambia `iniciar-red-local`, que ahora guarda la IP y el puerto en el `.env` de cada equipo (así `git pull` ya no necesita `git stash`), y **cambia el script de Google** (`resources/drive/SincronizarCepre.gs`).

1. Cerrar la ventana de `iniciar-red-local`. En una consola, dentro de la carpeta del proyecto, ejecutar `git status`: debe listar como modificados solo `iniciar-red-local.bat` o `iniciar-red-local.ps1` (la IP y el puerto que se escribieron en ellos). Si aparece otro archivo, no seguir y revisarlo primero. Luego, **esta vez sin `git stash`**:

   ```powershell
   git checkout -- iniciar-red-local.bat iniciar-red-local.ps1
   git pull origin main
   ```

   `git checkout` descarta la IP y el puerto escritos en esos archivos: desde la 1.8.6 no se editan y la IP se guarda en el `.env` (ver 6.16.5). No se pierden: el script los toma del `APP_URL` del `.env`, donde los dejó la última vez que se inició.
2. Hacer doble clic en `actualizar-sistema.bat`: debe decir que no hay migraciones pendientes (`Nothing to migrate`). Luego iniciar con `iniciar-red-local.bat` y revisar que la línea `IP: … Puerto: …` muestre la IP y el puerto de siempre; quedan guardados en el `.env` como `RED_LOCAL_IP` y `RED_LOCAL_PUERTO`. El menú lateral debe decir `v1.8.6`.

   Si por costumbre se hizo `git stash` y `git stash pop` y aparece un conflicto en `iniciar-red-local`, resolverlo con `git checkout HEAD -- iniciar-red-local.bat iniciar-red-local.ps1` y luego `git stash drop`.

   En las próximas actualizaciones basta con `git pull origin main`, sin `git stash`.
3. Actualizar el script de Google como en `CONFIGURACION_DRIVE_CEPRE.md`, 8.2: pegar el código nuevo conservando `TOKEN` y `CARPETA_ID`, y publicarlo como **Nueva versión** en la implementación que ya existe, para que la URL no cambie. Hacerlo antes de corregir el DNI de algún alumno: con el script anterior, la fila del DNI corregido se quitaría y se crearía otra sin su asistencia.
4. Ejecutar `php artisan cepre:sincronizar-drive --vista-previa`: debe terminar sin errores; si falla, revisar en el paso 3 que se conservaron `TOKEN` y `CARPETA_ID`.
5. En `Inscripciones`, abrir el detalle de una inscripción: debe aparecer el botón `Corregir datos`. Al abrirlo se ven los datos del postulante; no hace falta guardar, seleccionar `Cancelar`.

## 7. Verificación de la instalación local

Realizar las siguientes validaciones:

1. abrir `http://cepre-unu.test` o `https://cepre-unu.test`;
2. verificar que cargue el login;
3. verificar acceso a base de datos;
4. verificar que no haya error de Vite manifest;
5. verificar que exista `public/storage`;
6. verificar que el usuario inicial haya sido sembrado.

Usuario inicial esperado por el seeder base:

- usuario: `superadmin`

Si se ejecutó el seeder de desarrollo/demo, pueden existir usuarios adicionales.

## 8. Estructura recomendada de variables `.env`

## 8.1. Local Windows

```env
APP_NAME="CEPRE UNU"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://cepre-unu.test
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=cepre_unu
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public

URL_API_RENIEC=
TOKEN_API_RENIEC=
RENIEC_ALLOW_INSECURE_SSL=true
```

## 8.2. Producción Ubuntu

```env
APP_NAME="CEPRE UNU"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cepre_unu
DB_USERNAME=cepre_unu
DB_PASSWORD=CAMBIAR_ESTA_CLAVE

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public

URL_API_RENIEC=https://tu-endpoint-reniec
TOKEN_API_RENIEC=tu_token_reniec
RENIEC_ALLOW_INSECURE_SSL=false
```

## 9. Instalación en Ubuntu Server para producción

Esta sección asume un servidor limpio Ubuntu Server 22.04 LTS o superior.

## 9.1. Datos de ejemplo usados en esta guía

Ajustar según el entorno real:

- dominio: `cepre.tu-dominio.edu.pe`
- ruta del proyecto: `/var/www/cepre-unu`
- usuario de despliegue opcional: `deploy`
- usuario del servicio web: `www-data`

## 9.2. Actualizar el servidor

```bash
sudo apt update
sudo apt upgrade -y
```

## 9.3. Instalar dependencias del sistema

```bash
sudo apt install -y nginx mysql-server unzip git curl supervisor software-properties-common
```

## 9.4. Instalar PHP 8.4 y extensiones necesarias

Si el repositorio del sistema no ofrece PHP 8.4 de forma directa, agregar el PPA de Ondrej:

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
```

Instalar PHP-FPM y extensiones:

```bash
sudo apt install -y php8.4 php8.4-fpm php8.4-cli php8.4-mysql php8.4-bcmath php8.4-curl php8.4-mbstring php8.4-xml php8.4-zip php8.4-intl php8.4-gd php8.4-common php8.4-opcache
```

## 9.5. Instalar Composer

```bash
cd /tmp
curl -sS https://getcomposer.org/installer -o composer-setup.php
php composer-setup.php
sudo mv composer.phar /usr/local/bin/composer
composer --version
```

## 9.6. Instalar Node.js 22 LTS

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node -v
npm -v
```

## 9.7. Crear la base de datos y el usuario MySQL

Ingresar a MySQL:

```bash
sudo mysql
```

Ejecutar:

```sql
CREATE DATABASE cepre_unu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cepre_unu'@'localhost' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
GRANT ALL PRIVILEGES ON cepre_unu.* TO 'cepre_unu'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 9.8. Desplegar el código del proyecto

Ejemplo:

```bash
sudo mkdir -p /var/www
cd /var/www
sudo git clone <URL_DEL_REPOSITORIO> cepre-unu
sudo chown -R $USER:$USER /var/www/cepre-unu
cd /var/www/cepre-unu
```

## 9.9. Instalar dependencias del proyecto

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

## 9.10. Configurar el archivo `.env`

```bash
cp .env.example .env
```

Editar `.env` con los valores productivos reales.

## 9.11. Generar APP_KEY

```bash
php artisan key:generate
```

## 9.12. Ejecutar migraciones y seeders base

```bash
php artisan migrate --force
php artisan db:seed --no-interaction --force
```

Si se desea crear un ciclo académico inicial:

```bash
php artisan db:seed --class=AcademicBootstrapSeeder --no-interaction --force
```

No ejecutar `DevelopmentDataSeeder` en producción salvo que sea un entorno de pruebas internas.

## 10. Configuración del servidor web Nginx

Laravel debe ser servido desde el directorio `public/`, no desde la raíz del proyecto.

Crear:

```bash
sudo nano /etc/nginx/sites-available/cepre-unu
```

Contenido sugerido:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name cepre.tu-dominio.edu.pe;

    root /var/www/cepre-unu/public;
    index index.php index.html;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Habilitar el sitio:

```bash
sudo ln -s /etc/nginx/sites-available/cepre-unu /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

## 10.1. Configurar HTTPS con Let’s Encrypt

Instalar Certbot:

```bash
sudo apt install -y certbot python3-certbot-nginx
```

Emitir certificado:

```bash
sudo certbot --nginx -d cepre.tu-dominio.edu.pe
```

Resultado esperado:

- el sitio debe quedar accesible por HTTPS;
- Nginx debe redirigir correctamente a la configuración segura si así se elige.

## 11. Configuración de permisos y almacenamiento

Laravel necesita permisos correctos en:

- `storage/`
- `bootstrap/cache/`

Aplicar:

```bash
sudo chown -R www-data:www-data /var/www/cepre-unu
sudo find /var/www/cepre-unu -type f -exec chmod 644 {} \;
sudo find /var/www/cepre-unu -type d -exec chmod 755 {} \;
sudo chmod -R 775 /var/www/cepre-unu/storage
sudo chmod -R 775 /var/www/cepre-unu/bootstrap/cache
```

Crear el enlace público:

```bash
php artisan storage:link
```

## 12. Configuración de base de datos en producción

Validar que el `.env` tenga:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cepre_unu
DB_USERNAME=cepre_unu
DB_PASSWORD=CAMBIAR_ESTA_CLAVE
```

Verificar conexión:

```bash
php artisan migrate:status
```

## 13. Configuración final de Laravel en producción

## 13.1. Limpiar y regenerar cachés

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Notas importantes:

1. `config:cache` debe ejecutarse en producción, no durante desarrollo local;
2. una vez cacheada la configuración, Laravel ya no carga `.env` en cada request, por lo que todos los valores deben estar correctos antes de este paso.

## 13.2. Verificar modo producción

Confirmar:

```env
APP_ENV=production
APP_DEBUG=false
```

## 14. Cola, cron y tareas recomendadas

## 14.1. Estado actual del proyecto

En la revisión del proyecto actual:

1. no se encontraron jobs propios en `app/`;
2. las tareas programadas de `routes/console.php` son la sincronización con el Drive (cada 10 minutos, si está configurada) y la limpieza diaria de documentos temporales del asistente; en la PC Windows las ejecuta `php artisan schedule:work`, y en un servidor, el cron de 14.3;
3. la aplicación, sin embargo, tiene configurado `QUEUE_CONNECTION=database`.

Por ello:

- la cola puede dejarse preparada como configuración recomendada;
- el cron también puede dejarse listo como práctica estándar;
- ambos pueden activarse plenamente cuando el proyecto lo necesite.

## 14.2. Supervisor para `queue:work` en producción

Instalar Supervisor:

```bash
sudo apt install -y supervisor
```

Crear archivo:

```bash
sudo nano /etc/supervisor/conf.d/cepre-unu-worker.conf
```

Contenido sugerido:

```ini
[program:cepre-unu-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/cepre-unu/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/cepre-unu/storage/logs/worker.log
stopwaitsecs=3600
```

Activar Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start "cepre-unu-worker:*"
```

Cuando haya despliegues nuevos:

```bash
php artisan queue:restart
```

## 14.3. Cron para el scheduler

Aun cuando el proyecto hoy no tenga tareas programadas personalizadas, es una buena práctica dejar configurado el scheduler de Laravel:

```bash
crontab -e
```

Agregar:

```cron
* * * * * cd /var/www/cepre-unu && php artisan schedule:run >> /dev/null 2>&1
```

## 15. Despliegue inicial, actualización y despliegue automático

## 15.1. Despliegue inicial resumido

```bash
cd /var/www/cepre-unu
composer install --no-dev --optimize-autoloader
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --no-interaction --force
php artisan storage:link
npm run build
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo systemctl reload nginx
```

## 15.2. Actualización de una versión existente

```bash
cd /var/www/cepre-unu
git pull origin <rama-o-tag>
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
php artisan migrate --force
npm ci
npm run build
rm -f public/hot
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
sudo systemctl reload nginx
```

> `npm run build` se ejecuta después de `composer install` y de `php artisan optimize:clear` porque Wayfinder usa PHP para generar las rutas del frontend a partir de las rutas de Laravel. Si queda una caché de rutas de una versión anterior (de un `php artisan optimize` previo), Wayfinder genera las rutas viejas y la compilación falla con `Could not load resources/js/routes/...`.

## 15.3. Despliegue automático en DOM Cloud

El servidor de producción actual está en DOM Cloud y se actualiza solo. El flujo de trabajo es:

1. los cambios se hacen en la rama `develop`;
2. al subir a `develop`, GitHub Actions (`.github/workflows/ci.yml`) revisa el estilo con Pint, los tipos de TypeScript, compila los assets y ejecuta los tests; **no despliega**;
3. al unir `develop` en `main` y subir, se repite la revisión y, si pasa, el trabajo `Desplegar en DOM Cloud` llama al webhook de DOM Cloud, que en el servidor ejecuta:

   ```bash
   git reset --hard && git pull --ff-only origin main
   composer install --no-dev --optimize-autoloader --no-interaction
   php artisan optimize:clear
   php artisan migrate --force
   npm ci
   npm run build
   rm -f public/hot
   php artisan optimize:clear
   php artisan optimize
   chmod 0750 -R storage bootstrap/cache || true
   ```

Requisitos:

- los secretos `WEBHOOK_SECRET` y `WEBHOOK_AUTH` configurados en el repositorio de GitHub;
- Node.js 20.19+ o 22.12+ y PHP 8.4 en el servidor de DOM Cloud.

Que el trabajo de despliegue termine en verde solo indica que DOM Cloud recibió la orden; después hay que abrir el sitio y revisar el registro del despliegue en DOM Cloud (`Sitio web > cepre-unu > Despliegue`), donde se ve la salida de cada comando y el primero que falló.

## 16. Checklist de validación final

Validar como mínimo:

1. el dominio responde correctamente;
2. el login carga sin errores;
3. los assets CSS y JS cargan correctamente;
4. la base de datos conecta sin problemas;
5. `public/storage` existe;
6. `storage/` y `bootstrap/cache/` tienen permisos correctos;
7. el usuario inicial puede acceder;
8. si corresponde, la integración RENIEC responde correctamente;
9. Nginx y PHP-FPM están activos;
10. si se usa cola, Supervisor muestra el worker activo.

## 17. Solución de problemas frecuentes

## 17.1. Error de Vite manifest

Síntoma:

- error indicando que no se encuentra un archivo en el manifiesto de Vite.

Solución:

```bash
npm run build
```

Si la compilación falla con `Could not load resources/js/routes/...`, la caché de rutas es de una versión anterior: ejecutar `php artisan optimize:clear` y volver a compilar.

En Windows con los scripts, ejecutar `actualizar-sistema.bat` o `.\iniciar-red-local.bat -Compilar`. Si existe `public/hot` sin que esté corriendo `npm run dev`, eliminarlo.

En local, si se trabaja con servidor Vite:

```bash
npm run dev
```

## 17.2. Error de permisos en `storage` o `bootstrap/cache`

Síntoma:

- Laravel no puede escribir logs, caché o sesiones.

Solución:

```bash
sudo chown -R www-data:www-data /var/www/cepre-unu
sudo chmod -R 775 /var/www/cepre-unu/storage
sudo chmod -R 775 /var/www/cepre-unu/bootstrap/cache
```

## 17.3. Error de conexión a MySQL

Revisar:

1. que el servicio MySQL esté activo;
2. que el puerto sea correcto;
3. que el usuario y contraseña coincidan;
4. que la base de datos exista;
5. que el `.env` haya sido actualizado correctamente.

## 17.4. Error de archivos públicos no visibles

Verificar:

```bash
php artisan storage:link
```

## 17.5. Cola no procesa trabajos

Verificar:

1. `QUEUE_CONNECTION=database`;
2. tablas de cola migradas;
3. worker activo en Supervisor;
4. logs del worker;
5. reinicio de workers después de despliegue:

```bash
php artisan queue:restart
```

## 18. Recomendaciones de seguridad

1. nunca dejar `APP_DEBUG=true` en producción;
2. cambiar inmediatamente credenciales por defecto;
3. usar HTTPS en producción;
4. restringir el acceso SSH por llave cuando sea posible;
5. no ejecutar seeders de desarrollo en producción;
6. proteger el archivo `.env`;
7. mantener actualizado Ubuntu y dependencias del sistema;
8. limitar permisos de escritura solo a las carpetas necesarias;
9. realizar respaldos periódicos de base de datos y `storage/app/public`.

## 19. Referencias oficiales consultadas

Las siguientes fuentes oficiales respaldan este manual:

1. Laravel Herd para Windows:
   [https://herd.laravel.com/docs/windows/getting-started/installation](https://herd.laravel.com/docs/windows/getting-started/installation)
2. Herd Sites:
   [https://herd.laravel.com/docs/windows/getting-started/sites](https://herd.laravel.com/docs/windows/getting-started/sites)
3. Herd MySQL:
   [https://herd.laravel.com/docs/windows/herd-pro-services/mysql](https://herd.laravel.com/docs/windows/herd-pro-services/mysql)
4. Herd Secure Sites:
   [https://herd.laravel.com/docs/windows/sites/securing-sites](https://herd.laravel.com/docs/windows/sites/securing-sites)
5. Laravel Installation:
   [https://laravel.com/docs/13.x/installation](https://laravel.com/docs/13.x/installation)
6. Laravel Configuration:
   [https://laravel.com/docs/13.x/configuration](https://laravel.com/docs/13.x/configuration)
7. Laravel Filesystem:
   [https://laravel.com/docs/13.x/filesystem](https://laravel.com/docs/13.x/filesystem)
8. Laravel Queues:
   [https://laravel.com/docs/13.x/queues](https://laravel.com/docs/13.x/queues)

