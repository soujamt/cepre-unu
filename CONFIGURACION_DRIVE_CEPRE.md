# UNIVERSIDAD NACIONAL DE UCAYALI
## CENTRO PREUNIVERSITARIO - CEPRE UNU
### CONFIGURACIÓN DE LA SINCRONIZACIÓN CON EL DRIVE

**Versión:** 2.0 (sistema 1.8.5)  
**Dirigido a:** responsable del sistema y de la cuenta de Google de CEPRE UNU virtual  
**Fecha:** Diciembre 2026

---

## 1. Para qué sirve

El sistema funciona solo en la red local del CEPRE (la PC Windows). Los postulantes no pueden entrar desde su casa, así que consultan sus datos y su aula en el **buscador de estudiantes**, que lee la hoja DATA del Drive de **CEPRE UNU virtual**. Con esa misma hoja se generan los enlaces y el QR de la asistencia.

Antes, esa hoja se llenaba a mano. Ahora el sistema la mantiene al día solo, junto con la hoja de pagos y las fotos:

- **cada 10 minutos**, mientras el sistema está encendido;
- y **al momento**, con el botón **Drive** del listado de inscripciones.

Es temporal: cuando el sistema tenga un servidor en internet, el Drive ya no hará falta.

## 2. Cómo funciona

```
PC Windows (sistema CEPRE UNU, red local)
   │  cada 10 minutos o con el botón "Drive"
   │  envía los datos y las fotos del proceso + una clave secreta
   ▼
Apps Script "Sincronización CEPRE" (en la cuenta de Google de CEPRE UNU virtual)
   │  comprueba la clave y escribe en el Drive
   ▼
Mi unidad › PROCESOS                                ← CARPETA_ID
   └── 2027-III/
       └── MATRÍCULA/
           ├── DATA_2027-III/
           │   └── DATA CEPRE-UNU 2027-III          ← pestaña DATA
           ├── FOTOS_2027-III/
           │   └── 71234567.jpg, ...                ← una foto por DNI
           ├── PAGOS_2027-III/
           │   └── PAGOS 2027-III                   ← pestaña PAGOS
           ├── ASISTENCIA ESTUDIANTE_2027-III/      ← la maneja el CEPRE
           └── CONVENIOS_2027-III/                  ← la maneja el CEPRE
   ▲
   │  lee la hoja DATA
Buscador de estudiantes (el script que ya usan)
```

- El **Apps Script** es un pequeño programa que se pega una sola vez en la cuenta de Google. El sistema no puede escribir directamente en el Drive: el script recibe los datos y los escribe.
- La **clave secreta** (`TOKEN`) la conocen solo el script y el sistema. Sin ella nadie puede escribir en el Drive.
- Las carpetas y hojas que **ya existen se reutilizan**: mismo archivo y mismo enlace, así el buscador sigue funcionando. Las que faltan se crean solas, por ejemplo al empezar un proceso nuevo.
- Las carpetas **ASISTENCIA** y **CONVENIOS** (y cualquier otra) no se tocan.

### 2.1. Hoja DATA

El sistema escribe sus columnas **buscándolas por el nombre del encabezado**, en este orden:

| Columnas | Contenido |
|---|---|
| `NRO_REG` | El **N° registro Drive** de la inscripción: el correlativo 1, 2, 3… del proceso, que el sistema asigna al registrarla y se ve en el detalle de la inscripción. No cambia: si se anula una inscripción, los demás conservan su número y en la hoja queda un salto. Es el mismo número de la columna `N° REG.` de la hoja PAGOS |
| `FECHA_Y_HORA` … `DIRECCION` | Datos del postulante con los códigos del formato CEPRE |
| `CONTACTO_EMERGENCIA`, `CELULAR_EMERGENCIA` | El apoderado o contacto de emergencia |
| `GRADUACION` … `LENGUA_EXTRANJERA` | Colegio, postulaciones anteriores y lenguas |
| `MODALIDAD`, `SEDE`, `PROCESO`, `CARRERA PROFESIONAL`, `TURNO` | La postulación |
| `UBICACIÓN`, `AULA` | El aula asignada y dónde queda (piso y local, o `VIRTUAL`) |
| `MODALIDAD_DE_PAGO`, `PARENTESCO_UNU_O_N°_RESOLUCIÓN`, `IMPORTE TOTAL` | El pago, como en la ficha; los de convenio dicen `CONVENIO` |
| `ESTADO`, `OBSERVACIÓN` | `APTO` o `NO APTO`, y la observación de la inscripción |
| `FOTO` | Enlace a la foto del alumno en `FOTOS_{proceso}` |

Además:

- **Una fila por alumno**, reconocida por su **DNI** (`NUMERO_DOCUMENTO`), en orden de inscripción. Las inscripciones anuladas no van, y la fila de un DNI que ya no está en el sistema se quita.
- Las columnas que el sistema **no llena** se conservan en la fila de cada alumno: `EST_ASIST` y cualquier otra que el CEPRE agregue.
- Para los alumnos nuevos, el script completa:
  - **`URL_ASIST`**: el enlace del formulario de asistencia con el DNI del alumno. Se arma igual que el de los alumnos que ya lo tienen: el enlace termina en el DNI, así que toma lo que va antes;
  - **`URL_QR`**: el QR de ese enlace, con el mismo formato que los demás (`quickchart.io`).
  Los enlaces que ya existen no se cambian. En un proceso nuevo, el primero se escribe a mano (ver 6.2).

### 2.2. Hoja PAGOS

| Columna | Contenido |
|---|---|
| `NRO.`, `FECHA`, `DNI`, `REFERENCIA`, `IMPORTE`, `N° OPERACIÓN` | Datos del pago |
| `UBICACIÓN` | Dónde se pagó: `RECAUDACIÓN BBVA N° 13248` para el TXT, o la que se eligió en el pago manual |
| `ESTADO` | `0` libre, `1` registrado en una inscripción |
| `N° REG.`, `SEDE` | N° registro Drive de la inscripción donde se usó el pago (el mismo `NRO_REG` de la hoja DATA) y su sede; `-` si está libre |
| `OBSERVACIÓN` | Observación del pago |

Incluye los pagos usados en inscripciones del proceso y los pagos libres hechos después de que terminó el proceso anterior. La pestaña se reescribe completa.

### 2.3. Fotos

- Cada foto del sistema se sube a `FOTOS_{proceso}` con el nombre `{DNI}.jpg` y se comparte con enlace (solo lectura), para que el buscador la muestre.
- Solo se suben las que faltan o las que cambiaron en el sistema. Las fotos que el CEPRE subió a mano se respetan y no se reemplazan.
- Se suben hasta **60 fotos** por sincronización automática y **15** con el botón **Drive**; las demás, en las siguientes. Para subirlas todas de una vez (por ejemplo, la primera vez), ver 5.6.

### 2.4. Qué proceso se sincroniza

- **Automático (cada 10 minutos):** el proceso **vigente**, es decir, el que está abierto según sus fechas. Si no hay ninguno abierto, el más reciente que tenga inscripciones.
- **Botón Drive:** el proceso elegido en el filtro del listado de inscripciones.
- **Consola:** `php artisan cepre:sincronizar-drive --proceso=ID` sincroniza el proceso con ese ID.

### 2.5. Qué pasa con lo que ya está en el Drive

La sincronización no borra la hoja ni empieza de cero: actualiza la fila de cada alumno, que encuentra por su DNI. Pero no es un "completar lo que falta":

- **En las columnas del sistema manda el sistema.** Cada sincronización las reescribe con lo que tiene el sistema, aunque en el Drive digan otra cosa. Si un dato se escribió solo en el Drive (por ejemplo, un celular que no está en el sistema), esa celda queda vacía.
- **Las demás columnas se conservan** en la fila de cada alumno: `EST_ASIST`, `URL_ASIST`, `URL_QR` y las que agregue el CEPRE. `FOTO` solo cambia si la foto `{DNI}.jpg` está en `FOTOS_{proceso}`.
- **Se quitan las filas** cuyo DNI no está en el sistema o está anulado, las que repiten un DNI y las que no tienen DNI.
- **DNI corregido en el sistema** (con `Corregir datos` en el detalle de la inscripción): la fila del alumno no se quita, sino que pasa al DNI nuevo con todas sus columnas, incluida la asistencia; el final de `URL_ASIST` y de `URL_QR` cambia al DNI nuevo, y su foto `{DNI}.jpg` de `FOTOS_{proceso}` se renombra. Si el DNI nuevo ya tenía otra fila en la hoja, no se mueve nada.
- **Las filas quedan en el orden de inscripción del sistema**, y `NRO_REG` pasa a ser el N° registro Drive de cada alumno.
- **La hoja PAGOS se reescribe completa.**

Para saber de antemano qué cambiaría, use la **vista previa** (no escribe nada en el Drive):

```bat
php artisan cepre:sincronizar-drive --vista-previa
```

Muestra, para cada hoja:
- cuántas filas tiene ahora y cuántas tendría;
- las filas que pasarían a un DNI corregido en el sistema, con el DNI anterior, el nuevo y el nombre;
- los alumnos que se agregarían y las filas que se quitarían, con su DNI y su nombre;
- si cambiaría el orden de las filas y qué columnas se agregarían al final;
- una tabla con las celdas que cambiarían en cada columna y cuántas **quedarían vacías**;
- las fotos que se subirían.

Una fecha o un número que en el Drive tiene otro formato pero el mismo valor no cuenta como cambio. Si la vista previa muestra algo que no se espera (por ejemplo, celdas que quedarían vacías), corrija primero el dato en el sistema y vuelva a revisar.

---

## 3. Requisitos

- La PC Windows con el sistema **actualizado** a la versión 1.8.5 o posterior (`git pull origin main` y `actualizar-sistema.bat`).
- **Internet** en la PC Windows.
- Acceso a la **cuenta de Google de CEPRE UNU virtual**, dueña de la carpeta **PROCESOS**.

---

## 4. Paso 1: crear el Apps Script (en Google, una sola vez)

Se puede hacer desde cualquier computadora.

1. Entrar a **https://script.google.com** con la cuenta de **CEPRE UNU virtual**.
2. Seleccionar **Nuevo proyecto**. Arriba a la izquierda, cambiar el nombre *Proyecto sin título* por **Sincronización CEPRE**.
3. Borrar el contenido que trae el editor (`function myFunction() {...}`).
4. Abrir el archivo **`resources/drive/SincronizarCepre.gs`** de la carpeta del sistema (con el Bloc de notas), copiar **todo** su contenido y pegarlo en el editor.
5. Completar los valores del inicio del script:

   ```js
   const TOKEN = 'CAMBIE-ESTA-CLAVE';
   const CARPETA_ID = '';
   ```

   - **`TOKEN`**: inventar una clave larga, de 30 a 40 letras y números al azar, sin espacios. Ejemplo de forma (no use este): `Cepre2026xK9mPq4Lw7Zt2Rb8Ns5Vh3Jd6`. **Anotarla**, porque se usa en el paso 2.
   - **`CARPETA_ID`**: el identificador de la carpeta **PROCESOS** (la que contiene `2027-III`, `2028-I`…). Para obtenerlo, abrir la carpeta en el Drive y mirar la dirección del navegador:

     ```
     https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz
                                            └──────── CARPETA_ID ────────┘
     ```

6. Seleccionar **Guardar** (ícono de disquete o `Ctrl + S`).
7. Seleccionar **Implementar** → **Nueva implementación**.
8. En *Seleccionar tipo* (ícono de engranaje), elegir **Aplicación web** y configurar:
   - **Descripción:** `Sincronización CEPRE`;
   - **Ejecutar como:** **Yo** (la cuenta de CEPRE UNU virtual);
   - **Quién tiene acceso:** **Cualquier usuario**. Es necesario para que el sistema pueda enviar los datos; sin la clave, el script rechaza cualquier envío.
9. Seleccionar **Implementar**. Google pedirá autorización:
   1. **Autorizar acceso** y elegir la cuenta de CEPRE UNU virtual;
   2. si aparece *"Google no ha verificado esta aplicación"*, seleccionar **Configuración avanzada** → **Ir a Sincronización CEPRE (no seguro)**. Es normal: el script es propio y no está publicado para otros;
   3. **Permitir** el acceso al Drive y a las hojas de cálculo.
10. Copiar la **URL de la aplicación web**. Tiene esta forma y termina en `/exec`:

    ```
    https://script.google.com/macros/s/AKfycbx....................../exec
    ```

11. **Comprobar:** pegar esa URL en el navegador. Debe mostrar:

    ```json
    {"ok":true,"mensaje":"Receptor CEPRE UNU activo"}
    ```

    Si en cambio pide iniciar sesión, en el punto 8 no se eligió *Cualquier usuario*.

---

## 5. Paso 2: configurar la PC Windows (una sola vez)

1. **Antes de la primera sincronización**, hacer una copia de la hoja DATA actual: en el Drive, clic derecho sobre `DATA CEPRE-UNU {proceso}` → **Hacer una copia**. Si algo no queda como se esperaba, se puede comparar o recuperar desde ahí (también desde *Archivo → Historial de versiones*).
2. **Detener el sistema** (`Ctrl + C` en la ventana de `iniciar-red-local`). Si queda abierto, la sincronización automática podría escribir en el Drive antes de revisar la vista previa.
3. Abrir la carpeta del sistema en la PC Windows.
4. Abrir el archivo **`.env`** con el Bloc de notas. Si no se ve, activar en el Explorador *Vista → Mostrar → Elementos ocultos*.
5. Agregar al final estas dos líneas, con los valores del paso 1:

   ```env
   DRIVE_SYNC_URL=https://script.google.com/macros/s/AKfycbx....../exec
   DRIVE_SYNC_TOKEN=la-misma-clave-que-se-puso-en-TOKEN
   ```

   - Sin espacios antes ni después del `=`.
   - La clave debe ser **exactamente igual** a la del script, con mayúsculas y minúsculas.

6. Guardar el archivo.
7. Abrir una consola (`cmd`) en la carpeta del sistema y revisar la **vista previa** (ver 2.5):

   ```bat
   php artisan config:clear
   php artisan cepre:sincronizar-drive --vista-previa
   ```

   Revisar sobre todo las filas que se quitarían y la columna *Quedarían vacías*. Si algo no está bien, corregirlo en el sistema y repetir la vista previa.
8. Cuando la vista previa esté bien, sincronizar:

   ```bat
   php artisan cepre:sincronizar-drive --fotos=2000
   ```

   `--fotos=2000` sube de una vez todas las fotos que falten (puede tardar unos minutos). Si todo está bien, responde algo así:

   ```
   DATA CEPRE-UNU 2027-III: 46 filas.
   PAGOS 2027-III: 120 filas.
   Fotos: 20 subidas.
   ```

9. Revisar en el Drive:
   - la hoja `DATA CEPRE-UNU {proceso}`: una fila por alumno, con su N° registro Drive en `NRO_REG`, su aula y, al final, `FOTO`, `EST_ASIST`, `URL_ASIST` y `URL_QR`;
   - la carpeta `FOTOS_{proceso}`, con las fotos;
   - la hoja `PAGOS {proceso}`;
   - que el buscador de estudiantes siga mostrando bien los datos de un DNI.
10. Volver a iniciar el sistema con `iniciar-red-local.bat`. Desde ahí se sincroniza solo cada 10 minutos.

---

## 6. Paso 3: el buscador de estudiantes y la asistencia

### 6.1. Buscador

El buscador debe leer la hoja **`DATA CEPRE-UNU {proceso}`** de `DATA_{proceso}`. La hoja del proceso actual es la misma de siempre, así que no hay que cambiar nada. Si el buscador lee las columnas por posición (A, B, C…), revisar que apunte a las correctas: el sistema no cambia el orden de las columnas de una hoja que ya existe.

En cada **proceso nuevo** se crea una hoja nueva (`DATA CEPRE-UNU 2028-I`). Hay que actualizar el buscador para que lea la hoja del proceso nuevo.

### 6.2. Asistencia en un proceso nuevo

`URL_ASIST` se arma copiando el enlace de los alumnos que ya lo tienen. En un proceso nuevo, con su propio formulario de asistencia, la hoja empieza vacía y no hay de dónde copiarlo: `URL_ASIST` y `URL_QR` quedan **vacías**.

1. Crear el formulario de asistencia del proceso nuevo.
2. En la hoja `DATA CEPRE-UNU {proceso}`, escribir a mano el `URL_ASIST` de un alumno: el enlace prellenado del formulario nuevo, que termina con su DNI.
3. En la siguiente sincronización (a los 10 minutos o con el botón **Drive**), el sistema completa `URL_ASIST` y `URL_QR` de todos los demás alumnos, y el QR del que se escribió a mano.

---

## 7. Uso diario

- Encender el sistema como siempre con **`iniciar-red-local.bat`**. Además de la ventana del servidor se abre una **ventana minimizada** llamada `schedule:work`:
  - mientras esté abierta, la sincronización se hace **sola cada 10 minutos**;
  - **no cerrarla**. Se cierra sola al detener el servidor con `Ctrl + C`. Si se cierra la ventana principal con la X, cerrar también esa.
- Para sincronizar **al momento** (por ejemplo, después de asignar aulas): **Inscripciones** → botón **Drive**. Al pasar el mouse sobre el botón se ve la fecha de la última sincronización.
  - El botón solo aparece si la PC tiene la configuración del paso 2 y el usuario tiene permiso para exportar inscripciones.
- Si la PC se queda **sin internet**, el botón muestra un aviso y el sistema sigue funcionando con normalidad en la red local. El Drive se pone al día en la siguiente sincronización con conexión.

### 7.1. Reglas para el Drive

- **Los datos de los alumnos se corrigen en el sistema, no en la hoja.** En cada sincronización, las columnas del sistema (de `NRO_REG` a `OBSERVACIÓN`, y `FOTO` cuando el alumno tiene foto) se reescriben con lo que dice el sistema.
- Las columnas que no son del sistema (`EST_ASIST`, `URL_ASIST`, `URL_QR` y las que se agreguen) se conservan en la fila de cada DNI. Si tienen fórmulas, quedan guardadas como valores.
- La hoja **PAGOS** se reescribe completa: no escribir a mano en ella. Para notas o resúmenes, usar **otra pestaña** del mismo archivo.
- **No cambiar el nombre** de las hojas, de las pestañas `DATA` y `PAGOS`, de las carpetas `MATRÍCULA`, `DATA_…`, `FOTOS_…`, `PAGOS_…` ni de los encabezados de las columnas. Si se cambian, el script crea otras nuevas.
- Para una foto distinta de la del sistema, subirla a `FOTOS_{proceso}` con el nombre `{DNI}.jpg`: el sistema la respeta.

---

## 8. Mantenimiento

### 8.1. Cambiar la clave

1. En el script, cambiar `TOKEN` y guardar.
2. Publicar la nueva versión (8.2).
3. En la PC Windows, cambiar `DRIVE_SYNC_TOKEN` en el `.env` y ejecutar `php artisan config:clear`.

### 8.2. Actualizar el código del script

Si llega una versión nueva de `resources/drive/SincronizarCepre.gs` (por ejemplo, la de la versión 1.8.6, que mueve la fila y la foto de un alumno con el DNI corregido):

1. pegar el código nuevo en el editor del script, conservando los valores de `TOKEN` y `CARPETA_ID`;
2. **Implementar** → **Gestionar implementaciones** → lápiz (editar) → *Versión*: **Nueva versión** → **Implementar**.

Así la URL `/exec` **no cambia** y no hay que tocar el `.env`. Si en lugar de eso se usa *Nueva implementación*, se genera **otra URL** y hay que actualizar `DRIVE_SYNC_URL`.

### 8.3. Desactivar la sincronización

Borrar o dejar vacías `DRIVE_SYNC_URL` y `DRIVE_SYNC_TOKEN` en el `.env` y ejecutar `php artisan config:clear`. El botón **Drive** desaparece y la tarea automática deja de ejecutarse.

---

## 9. Problemas frecuentes

| Mensaje del sistema | Causa | Solución |
|---|---|---|
| *La sincronización con el Drive no está configurada…* | Faltan `DRIVE_SYNC_URL` o `DRIVE_SYNC_TOKEN` en el `.env` | Completar el paso 2 y ejecutar `php artisan config:clear` |
| *No se pudo conectar con el Drive. Revise la conexión a internet de esta PC.* | Sin internet o la URL está mal escrita | Revisar la conexión y que la URL termine en `/exec` |
| *El Drive no respondió como se esperaba. Revise que el script esté publicado…* | El script no tiene acceso *Cualquier usuario*, o la URL no es la de la aplicación web | Revisar el punto 8 del paso 1; abrir la URL en el navegador debe mostrar `{"ok":true,...}` |
| *El Drive rechazó la sincronización: clave incorrecta…* | `TOKEN` y `DRIVE_SYNC_TOKEN` no coinciden | Copiar la misma clave en los dos lados y ejecutar `php artisan config:clear` |
| *El Drive rechazó la sincronización: hay otra sincronización en curso* | Coincidió el botón con la tarea automática | Esperar un minuto y volver a intentar |
| *El Drive rechazó la sincronización: acción desconocida…* | El script del Drive es de una versión anterior | Pegar el script nuevo y publicar una nueva versión (8.2) |
| *El Drive rechazó la sincronización: …* con otro detalle | Error al escribir (por ejemplo, `CARPETA_ID` incorrecto o sin permiso sobre la carpeta) | Revisar `CARPETA_ID` y que la carpeta sea de la cuenta que ejecuta el script |
| El botón **Drive** no aparece | Falta la configuración o el usuario no tiene permiso de exportar | Revisar el paso 2 y el rol del usuario |
| Las hojas no se actualizan solas | La ventana `schedule:work` está cerrada | Reiniciar con `iniciar-red-local.bat` |
| Aparece una carpeta o una hoja nueva en lugar de la de siempre | Se cambió el nombre de una carpeta, de una hoja o de `CARPETA_ID` | Devolverle el nombre original y borrar la duplicada |
| `URL_ASIST` y `URL_QR` quedan vacías en los alumnos nuevos | La hoja no tiene ningún alumno con `URL_ASIST` (proceso nuevo) | Ver 6.2 |
| La columna `FOTO` tiene el enlace pero el buscador no muestra la foto | La foto no está compartida con enlace (la cuenta no lo permite) | En `FOTOS_{proceso}`, compartir la carpeta: *Cualquier persona con el enlace* → *Lector* |

---

## 10. Seguridad

- Guardar el `TOKEN` como una contraseña: quien lo tenga puede escribir en esas carpetas.
- El `.env` de la PC Windows contiene la clave: no compartirlo ni subirlo a internet.
- La aplicación web solo escribe y no devuelve datos de los postulantes. Al abrir la URL en el navegador solo muestra `{"ok":true,...}`.
- Las fotos quedan visibles para quien tenga su enlace, igual que las que el CEPRE ya compartía para el buscador.
- El script se ejecuta con la cuenta de CEPRE UNU virtual. Si se cambia la cuenta dueña de la carpeta, hay que crear el script de nuevo con la cuenta nueva.
