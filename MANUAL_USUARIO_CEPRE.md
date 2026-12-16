# UNIVERSIDAD NACIONAL DE UCAYALI
## CENTRO PREUNIVERSITARIO - CEPRE UNU
### MANUAL DE USUARIO DEL SISTEMA DE INSCRIPCIONES

**Versión:** 1.8.3  
**Documento:** Manual de usuario funcional  
**Dirigido a:** SuperAdministrador y Gestor de Inscripciones CEPRE  
**Fecha:** Diciembre 2026

> **Cambios en la versión 1.2:** el pago se valida primero y el asistente pasa a tener 4 pasos; la modalidad se asigna sola según el año de egreso; cada proceso define su propia oferta (modalidades y carreras por sede); se agregaron los pagos manuales, el portal del postulante con revisión de las inscripciones en línea, las fotos, la ficha de matrícula, el carnet con QR y los códigos de Admisión. Se retiraron los expedientes, los convenios, los requisitos, los lugares de inscripción y las ofertas base. Los diagramas del flujo completo están en `FLUJO_PROCESOS_CEPRE.md`.

> **Cambios en la versión 1.3:** se renovó la interfaz. Las pantallas cambian sin recargar la página, los formularios se abren en un panel lateral a la derecha, las acciones delicadas (eliminar, anular, cambiar de estado) piden confirmación en un diálogo y los mensajes aparecen abajo a la derecha. El menú lateral agrupa los módulos en secciones que se pueden plegar, y el tema claro u oscuro se elige con el botón de la barra superior. Los módulos, permisos y procedimientos no cambian.

> **Cambios en la versión 1.8.6:** los datos personales de una inscripción registrada (nombres, DNI, nacimiento, contacto y perfil) se corrigen con `Corregir datos` en el detalle, con el motivo en el historial; al corregir el DNI, la foto pasa al documento nuevo y el Drive mueve la fila del alumno con su asistencia (ver 16.12). `Continuar registro` ya no cambia el documento de una inscripción registrada. En la hoja `PAGOS` del Drive, `N° REG.` es ahora el N° registro Drive del alumno, el mismo `NRO_REG` de la hoja `DATA`.

> **Cambios en la versión 1.8.5:** los pagos del TXT del banco se registran con su ubicación (`RECAUDACIÓN BBVA N° 13248`) y la ficha de matrícula la imprime; los que ya estaban importados se completaron. La ubicación se cambia con `Ubicación del TXT` en `Importaciones TXT` y solo afecta a los próximos TXT (ver 15.2). La sincronización con el Drive escribe en las carpetas del CEPRE (`PROCESOS/{proceso}/MATRÍCULA`), conserva las columnas de la asistencia y sube las fotos. Cada inscripción tiene su `N° registro Drive` (1, 2, 3… en el proceso), que se ve en el detalle (ver 16.7).

> **Cambios en la versión 1.8.4:** `Editar postulación` corrige también el año de egreso y la modalidad: al escribir el año, el sistema propone la modalidad que corresponde, sin cobrar el cambio; si la nueva modalidad no ofrece la carrera actual en su sede, la nueva carrera tampoco se cobra (ver 16.11). La página del QR del carnet muestra la foto del estudiante y, al final, su aula con el turno (ver 18.3).

> **Cambios en la versión 1.8.3:** el alumno `NO APTO` que ya pagó la primera cuota vuelve a tener carnet: en el detalle, en el menú de la fila, en la segunda hoja de la ficha, en `Carnets` y en el portal. Al leer su QR, la verificación dice `NO APTO · PAGO INCOMPLETO` y cuánto le falta pagar; cuando completa el pago, el mismo carnet sale `VÁLIDO`, sin reimprimirlo. El enlace del aula virtual sigue siendo solo para los `APTO`. Además, el carnet mide 18,62 × 6,2 cm (antes 19,7 × 5,45 cm), para que entre en la mica.

> **Cambios en la versión 1.8.2:** la inscripción queda `APTO` solo con el pago completo: con la primera cuota el alumno se inscribe, pero queda `NO APTO` hasta completar el pago, y al registrar el pago que completa el total pasa sola a `APTO` (las que estaban `APTO` con la segunda cuota pendiente pasaron a `NO APTO`). Mientras sea `NO APTO`, el alumno no tiene carnet, su QR figura `NO VÁLIDO` y el portal no le muestra el enlace del aula virtual; `Anular` aparece también en las `NO APTO`; en el carnet, la carrera, la modalidad, los apellidos y los nombres largos pasan a la línea siguiente en lugar de llegar hasta la foto; la foto del carnet lleva un marco verde y la de la ficha de matrícula uno negro, y ambas se imprimen con la proporción con que se guardaron.

> **Cambios en la versión 1.8.1:** el catálogo de colegios se reemplazó por el de códigos modulares del CEPRE, con el distrito correcto y el nivel de cada colegio (ver 12.7); la lista de distritos ahora es la oficial del RENIEC, con los que faltaban, como Huipoca y Alto Trujillo (ver 16.4); se puede corregir el DNI de un pago del TXT que sigue libre, cuando el alumno pagó con un DNI equivocado o con el de un familiar, sin cambiar los demás datos del banco (ver 15.6); editar un permiso en `Seguridad > Permisos` ya no le cambia la clave, que es con la que el sistema da los accesos; los permisos del sistema ya no se pueden deshabilitar, eliminar ni perder sus acciones (ver 11.3.2); una regla de pago sin `Vigente hasta` ya no impide registrar la inscripción (ver 13.4); y la foto del postulante ya no se ve estirada en la revisión del asistente.

> **Cambios en la versión 1.8:** cada aula pertenece a una sede o filial (las que ya existían pasaron a la sede central) y cada sede ofrece solo los turnos donde tiene aulas en el proceso; el aula se asigna entre las de la sede del alumno; el N° de registro lleva el número de la sede y un correlativo propio de cada sede (las inscripciones ya registradas conservan su número); la página de verificación del carnet muestra la modalidad de pago y el monto pagado; la lista de estudiantes de un aula o de un turno se descarga en Excel; se registran los convenios con municipalidades (ver 13.7), cuyos alumnos se inscriben con la opción `Por convenio` del paso 1, sin pago y solo en la modalidad ordinario; `Reportes de inscripciones` descarga la `Lista de estudiantes` en Excel; un archivo TXT del banco subido por error se elimina con todos sus pagos si ninguno se usó en una inscripción, y los pagos libres se eliminan uno por uno (ver 15.5); y el aviso de novedades muestra los cambios de uno en uno, con capturas numeradas (ver 9.4).

> **Cambios en la versión 1.7:** el estado de la inscripción se muestra como `APTO` (antes ACTIVA) y `NO APTO` (antes PENDIENTE) en todo el sistema: listado, filtros, detalle, inicio, reportes, Excel, portal y Drive; la identidad étnica es opcional; el proceso tiene un `Código de autorización` que conoce el responsable de la matrícula para continuar una beca o exoneración cuyo documento aún no se emite (la inscripción queda en revisión); los conceptos de pago tienen un `Uso`, y el cambio de carrera y el de turno se cobran por separado, cada uno con su regla de pago (sus fechas dicen cuándo se permite) y un pago libre del postulante; las aulas pueden ser virtuales, con el enlace de la clase en lugar de piso y lugar; `Turnos` muestra las aulas y los estudiantes de cada turno en el proceso actual y descarga la lista de estudiantes por aula en PDF; la ficha de matrícula trae el carnet en la segunda hoja y el carnet muestra el nombre del proceso; el Excel del reporte de inscripciones agrega el aula, el turno y el estado; y el sistema tiene la pantalla `Novedades` (el número de versión, abajo en el menú lateral) con lo que cambió en cada versión y cómo usarlo. La primera vez que cada usuario entra después de una actualización, el sistema le muestra lo nuevo (ver 9.4).

> **Cambios en la versión 1.6:** los exonerados (por ejemplo, Parentesco UNU, de S/ 0) se inscriben con la opción `Sin costo` del paso 1, sin registrar un pago, y quedan `EXONERADOS`; toda modalidad que pide documento (constancia o resolución) exige subirlo escaneado en el asistente; el detalle de la inscripción muestra el documento y permite subirlo o reemplazarlo; en el portal, el exonerado también se inscribe con `Sin costo` y sube su constancia escaneada, y la inscripción queda en revisión hasta que el personal verifica el documento original (si no se verifica, se anula); en el portal la beca también sube su resolución; ninguna inscripción con beca o exoneración se aprueba sin el documento escaneado; los pagos manuales ya no admiten importe 0; y la barra superior tiene el botón `Portal del postulante`.

> **Cambios en la versión 1.5:** la oferta del proceso define las carreras de cada sede **por modalidad**; en el asistente, el personal puede cambiar la modalidad sugerida por el año de egreso; la foto del postulante aparece desde el paso 2 en la ficha lateral; los pagos libres de una importación se pueden asociar a mano, aunque el DNI del pago sea otro, con un motivo; se puede editar la postulación (sede, carrera o turno) con confirmación e historial; los procesos se nombran con el periodo en romanos (2026-I); y el listado de inscripciones sincroniza con el Drive.

> **Cambios en la versión 1.4:** se actualizaron los nombres de botones y menús de la nueva interfaz. El inicio y el reporte de inscripciones muestran gráficos (con vista de tabla), la recaudación y la ocupación de aulas. Las validaciones las hace el servidor y marcan en rojo el campo con error. En el paso 1, si no hay un pago libre con los datos ingresados aparece un aviso; con 8 dígitos el tipo de documento DNI se elige solo; la lengua materna incluye `CASTELLANO`; el buscador de ubigeo ofrece primero Ucayali; el listado de inscripciones muestra la foto del postulante; y la consulta del portal avisa cuando el pago existe pero falta inscribirse.

---

## Índice

1. Introducción
2. Finalidad del documento
3. Alcance
4. Perfiles de usuario
5. Credenciales de referencia para entorno demo
6. Recomendaciones para la elaboración del documento final
7. Flujo general del sistema
8. Consideraciones previas al uso del sistema
9. Panel principal o inicio
10. Manual del perfil SuperAdministrador
11. Módulo Seguridad
12. Módulo Mantenedores
13. Módulo Configuración Académica
14. Manual del perfil Gestor de Inscripciones CEPRE
15. Módulo Pagos
16. Módulo Inscripciones
17. Módulo Fotos
18. Ficha de matrícula y carnet
19. Módulo Validar pagos
20. Módulo Reportes
21. Portal del postulante
22. Caso de uso integral del sistema
23. Buenas prácticas operativas
24. Errores operativos frecuentes
25. Datos demo cargados para el manual
26. Procedimiento para recargar datos de demostración
27. Conclusiones
28. Anexos sugeridos

---

## 1. Introducción

El presente manual de usuario describe de manera ordenada y funcional el uso del sistema CEPRE UNU para el proceso de inscripciones. Está pensado como material de capacitación, consulta operativa y apoyo institucional para el personal que administra y ejecuta las inscripciones.

El sistema permite gestionar usuarios, permisos, la oferta de cada proceso, aulas, pagos, inscripciones, fotos, fichas de matrícula y carnets, e incluye un portal público donde el postulante puede inscribirse en línea y consultar su inscripción.

El manual se organiza en dos perfiles funcionales:

- `SuperAdministrador`
- `Gestor de Inscripciones CEPRE`

Cada perfil tiene accesos y responsabilidades distintas dentro del sistema.

## 2. Finalidad del documento

La finalidad de este documento es:

1. Brindar una guía clara para el uso correcto del sistema.
2. Estandarizar el procedimiento de trabajo de los usuarios.
3. Facilitar la inducción de nuevo personal.
4. Servir como base para un manual institucional con capturas de pantalla.
5. Reducir errores operativos derivados del uso inadecuado de los módulos.

## 3. Alcance

Este manual comprende la descripción funcional de los siguientes módulos:

- inicio;
- seguridad;
- mantenedores;
- configuración académica;
- pagos;
- inscripciones;
- fotos, ficha de matrícula y carnet;
- validación de pagos;
- reportes;
- portal del postulante.

No forma parte de este documento la documentación técnica, la estructura de la base de datos, la instalación ni la administración de infraestructura. Esos temas están en `MANUAL_INSTALACION_CEPRE.md`.

## 4. Perfiles de usuario

### 4.1. SuperAdministrador

El perfil `SuperAdministrador` tiene acceso a todos los módulos. Su función es configurar, controlar y administrar la plataforma.

Entre sus responsabilidades se encuentran:

- administrar usuarios, roles y permisos;
- mantener los catálogos base: carreras, sedes, modalidades, turnos, aulas, conceptos de pago y colegios;
- crear cada proceso y configurar su oferta, sus aulas y sus reglas de pago;
- configurar los datos del carnet;
- registrar los códigos de Admisión al final del proceso;
- supervisar inscripciones, pagos y reportes.

### 4.2. Gestor de Inscripciones CEPRE

El perfil `Gestor de Inscripciones CEPRE` es el usuario operativo que ejecuta el proceso diario de inscripción.

Entre sus responsabilidades se encuentran:

- cargar el TXT del banco y registrar los pagos manuales;
- registrar nuevas inscripciones;
- revisar y aprobar las inscripciones hechas en el portal;
- subir las fotos de los postulantes;
- entregar la ficha de matrícula y el carnet;
- validar las cuotas siguientes;
- emitir reportes de inscripciones.

Este perfil no administra seguridad ni configuración académica.

## 5. Credenciales de referencia para entorno demo

Para las actividades de demostración y captura, se consideran las siguientes credenciales:

- `superadmin` / `password`
- `gestor.cepre` / `password`

En producción, la contraseña inicial de `superadmin` debe cambiarse al primer ingreso.

## 6. Recomendaciones para la elaboración del documento final

Para convertir este archivo en un documento institucional final en Word o PDF, se recomienda:

1. conservar la portada institucional;
2. incluir el logotipo institucional en la primera página;
3. insertar salto de página después de la portada;
4. generar una tabla de contenido automática;
5. incorporar capturas por cada módulo;
6. numerar todas las figuras;
7. usar encabezado y pie de página institucional.

### 6.1. Convención sugerida para capturas

Se recomienda utilizar la siguiente codificación:

- `Figura SA-01`, `Figura SA-02`, `Figura SA-03` para capturas asociadas al perfil `SuperAdministrador`.
- `Figura GI-01`, `Figura GI-02`, `Figura GI-03` para capturas asociadas al perfil `Gestor de Inscripciones CEPRE`.
- `Figura PP-01`, `Figura PP-02` para capturas del portal del postulante.

Ejemplos:

- `Figura SA-01: Pantalla de inicio de sesión`
- `Figura SA-08: Asignación de permisos al rol`
- `Figura GI-04: Paso 1 - Validación de pago`

## 7. Flujo general del sistema

El flujo funcional del sistema puede resumirse así:

1. el `SuperAdministrador` mantiene los catálogos base (carreras, sedes, modalidades, turnos, aulas, conceptos de pago y colegios);
2. el `SuperAdministrador` crea el proceso y configura su oferta, sus aulas, sus reglas de pago y el carnet;
3. el postulante paga en el banco o en una caja de la UNU; **sin pago no hay inscripción**;
4. el `Gestor de Inscripciones CEPRE` carga el TXT del banco del día o registra el pago manual; cada pago queda `LIBRE`;
5. la inscripción se registra de dos formas:
   - el gestor la registra en el asistente de 4 pasos, empezando por el pago; queda `APTO`;
   - el postulante se inscribe en el portal; queda `EN REVISIÓN` hasta que un gestor la aprueba;
6. el pago usado pasa a `REGISTRADO` y el sistema asigna un aula automáticamente;
7. el gestor sube la foto y entrega la ficha de matrícula y el carnet con QR;
8. las cuotas siguientes, si las hay, se validan desde `Pagos` o `Validar pagos`;
9. se generan reportes y, al final, la exportación con los códigos de Admisión.

Los diagramas de este flujo, con el detalle de cada estado, se encuentran en `FLUJO_PROCESOS_CEPRE.md`.

Referencias de imagen:
`[Figura SA-01: Pantalla de inicio de sesión]`
`[Figura SA-02: Panel principal del sistema]`

## 8. Consideraciones previas al uso del sistema

Antes de abrir las inscripciones, se debe verificar:

1. que exista un proceso `HABILITADO` cuya fecha y hora de apertura ya pasó y cuya fecha y hora de cierre aún no llega;
2. que el proceso tenga correcto el año desde el que es Extraordinario;
3. que la oferta del proceso tenga habilitada una modalidad para egresados, otra para estudiantes en colegio, y las carreras de cada sede;
4. que cada turno tenga aulas habilitadas con capacidad suficiente;
5. que existan reglas de pago habilitadas y vigentes en la fecha actual;
6. que el carnet tenga configurados el director, el cargo y la firma;
7. que el TXT del banco del día esté cargado;
8. que los usuarios tengan el rol adecuado.

Si no se cumplen, el sistema impide avanzar:

- sin proceso vigente con oferta y reglas de pago, el asistente no permite empezar;
- sin el pago cargado, no se encuentra en el paso 1;
- si el proceso no tiene habilitada la modalidad que corresponde al año de egreso, no se puede guardar la postulación;
- sin aula con cupo en el turno elegido, no se puede guardar la postulación.

## 9. Panel principal o inicio

El panel principal se muestra después de iniciar sesión. Resume cómo va el proceso vigente y da acceso a los módulos autorizados desde el menú lateral. El menú lateral muestra abierta solo la sección de la pantalla actual; las demás se despliegan con un clic. En la barra superior, quien trabaja con inscripciones tiene el botón `Portal del postulante`, que abre el portal en otra pestaña; al pasar el mouse muestra su dirección (ver 21).

### 9.1. Información que muestra

- **cabecera del proceso:** nombre, fechas de apertura y cierre, avance del periodo de inscripción y días que faltan, total de inscritos, inscripciones de hoy y pagos validados hoy;
- **indicadores:** `Aptos` (con su porcentaje), `En revisión` (inscripciones del portal), `Con saldo pendiente` y `Recaudado`, con una barra de lo recaudado frente a lo esperado;
- **gráficos:**
  - `Inscripciones por día` de los últimos 14 días (la columna resaltada es hoy);
  - `Estado de las inscripciones` (aptos, no aptos y anulados);
  - `Carreras con más inscritos` (las 8 primeras, por estado);
  - `Estado del pago` y `Por turno y sede`;
- `Para atender`: inscripciones en línea por aprobar, pagos por regularizar, inscripciones aptas sin aula y pagos del banco sin usar, cada una con su cantidad y un enlace a la pantalla donde se resuelve;
- `Ocupación de aulas`: inscripciones con aula frente a las vacantes de cada turno; la barra cambia de color al llegar al 80 % y al pasarse;
- `Últimas inscripciones`, con la foto del postulante (o sus iniciales si no tiene foto);
- `Accesos rápidos` a las pantallas más usadas.

Al pasar el mouse sobre un gráfico se ve el detalle de cada barra o sector, y el botón `Tabla` muestra las cifras exactas.

### 9.2. Procedimiento de revisión

1. ingresar al sistema;
2. revisar la cabecera del proceso y los indicadores;
3. atender los pendientes de `Para atender`, entrando con su enlace;
4. revisar la ocupación de aulas antes de que un turno se llene;
5. ingresar al módulo requerido desde el menú lateral o desde `Accesos rápidos`.

### 9.3. Resultado esperado

El usuario debe comprender rápidamente el estado actual de las inscripciones y acceder al módulo necesario.

Referencia de imagen:
`[Figura SA-03: Panel principal con indicadores]`

### 9.4. Novedades del sistema

Cada actualización del sistema queda registrada en la pantalla `Novedades`, con lo que cambió y cómo usarlo. Se abre con el número de versión que aparece abajo en el menú lateral (por ejemplo, `v1.7`).

- **Aviso al entrar:** la primera vez que un usuario entra después de una actualización, se abre la ventana `Novedades de la versión ...`, que muestra los cambios de uno en uno. Cada cambio trae su explicación, una captura de la pantalla y los pasos de `Cómo usarlo`. Se avanza con `Siguiente` y `Anterior` (o con las flechas del teclado), o con la barra de arriba. `Entendido`, en el último cambio, cierra el aviso, y `Ver todas` abre la pantalla de novedades. En los dos casos el aviso no vuelve a salir para ese usuario hasta la siguiente versión, aunque entre desde otro equipo. Mientras no lo vea, el número de versión del menú lateral muestra un punto azul.
- **Capturas con números:** los números azules de la captura son los de los pasos y señalan dónde se hace cada uno. Al pasar el mouse por un paso, su número se resalta en la captura. Al pulsar la captura, se abre en grande.
- **Pantalla `Novedades`:** la versión actual muestra cada cambio con el módulo donde está, una explicación, su captura, los pasos de `Cómo usarlo` y el botón `Ir a la pantalla`. Debajo están las versiones anteriores, con un resumen de lo que trajo cada una.
- **Según el perfil:** cada usuario ve solo los cambios de las pantallas a las que tiene acceso. Por ejemplo, el gestor no ve los cambios de `Reglas de pago` si su rol no tiene ese permiso.

Referencia de imagen:
`[Figura SA-03B: Aviso de novedades al entrar y pantalla Novedades]`

## 10. Manual del perfil SuperAdministrador

El perfil `SuperAdministrador` administra la estructura funcional del sistema. Su intervención se concentra en la configuración y el control general.

Este perfil utiliza principalmente los siguientes grupos de módulos:

1. Seguridad.
2. Mantenedores.
3. Configuración Académica.
4. Supervisión operativa.

## 11. Módulo Seguridad

El módulo Seguridad controla el acceso al sistema y la distribución de permisos.

### 11.1. Submódulo Usuarios

#### 11.1.1. Objetivo

Registrar, editar, activar y desactivar usuarios del sistema.

#### 11.1.2. Procedimiento

1. ingresar a `Seguridad > Usuarios`;
2. revisar el listado de usuarios registrados;
3. utilizar el buscador para localizar usuarios específicos;
4. seleccionar `Nuevo`;
5. completar:
   - nombre;
   - correo;
   - contraseña;
   - roles;
6. guardar la información;
7. verificar que el usuario aparezca en el listado;
8. editar o cambiar el estado del usuario cuando sea necesario.

#### 11.1.3. Resultado esperado

El usuario queda registrado y puede ingresar con los permisos de sus roles.

Referencias de imagen:
`[Figura SA-04: Listado de usuarios]`
`[Figura SA-05: Formulario de creación o edición de usuario]`

### 11.2. Submódulo Roles

#### 11.2.1. Objetivo

Crear perfiles funcionales agrupando permisos según las responsabilidades de cada tipo de usuario.

#### 11.2.2. Procedimiento

1. ingresar a `Seguridad > Roles`;
2. crear un rol con `Nuevo` o editar uno existente;
3. registrar nombre y descripción;
4. guardar la información;
5. abrir la asignación de permisos del rol;
6. marcar los permisos que correspondan;
7. guardar la asignación.

El rol `ADMINISTRADOR` tiene acceso total y no necesita permisos asignados. Para un gestor operativo se recomiendan los permisos de:

- inscripciones (ver, crear, editar, cambiar estado y exportar);
- pagos (ver, crear, editar y cambiar estado);
- fotos (ver, subir, eliminar y exportar);
- reportes de inscripciones (ver y exportar).

El permiso de **cambiar el estado de la inscripción** es el que permite aprobar las inscripciones del portal y anular inscripciones.

#### 11.2.3. Resultado esperado

El rol queda disponible para asociarse a usuarios y controlar sus funciones.

Referencias de imagen:
`[Figura SA-06: Listado de roles]`
`[Figura SA-07: Formulario del rol]`
`[Figura SA-08: Asignación de permisos]`

### 11.3. Submódulo Permisos

#### 11.3.1. Objetivo

Consultar y controlar los accesos por módulo y tipo de acción.

#### 11.3.2. Procedimiento

1. ingresar a `Seguridad > Permisos`;
2. revisar el listado de permisos;
3. utilizar el buscador para ubicar permisos específicos;
4. verificar las acciones de cada permiso y que esté habilitado.

Los permisos de cada módulo se crean junto con el sistema; normalmente no hace falta crear permisos nuevos. Al editar un permiso se pueden cambiar su nombre y sus acciones, pero no su clave (la que aparece debajo del nombre, como `pago`): el sistema da los accesos con ella.

Los permisos que usa el sistema llevan la marca `Del sistema`. Para que ningún módulo quede sin acceso:

- no se pueden deshabilitar ni eliminar; si uno quedó deshabilitado, se puede volver a habilitar;
- al editarlos, sus acciones aparecen marcadas y bloqueadas, con la nota `Del sistema`. Se les pueden agregar otras acciones, pero no quitar las suyas.

Para que un rol no entre a un módulo, se desmarcan las acciones de ese permiso en `Permisos del rol` (ver 11.2). No hace falta tocar el permiso.

Si un usuario no ve un módulo aunque su rol tenga el permiso, el responsable técnico puede revisar los permisos con el comando `php artisan cepre:revisar-permisos` (ver el manual de instalación, 6.16.15).

#### 11.3.3. Resultado esperado

Los permisos quedan disponibles para asignarse a los roles.

Referencia de imagen:
`[Figura SA-09: Listado de permisos]`

## 12. Módulo Mantenedores

Este módulo contiene los catálogos base. Se configuran una vez y se actualizan solo cuando cambia la oferta institucional. Las carreras que se ofrecen en cada sede ya no se definen aquí, sino en cada proceso (ver 13.2).

Orden recomendado:

1. Carreras.
2. Sedes.
3. Modalidades.
4. Turnos.
5. Aulas.
6. Conceptos de pago.
7. Colegios, solo para corregir o completar el catálogo precargado.

En todos los submódulos, el estado del registro (habilitado o deshabilitado) se cambia desde la columna `Acciones`. Un registro deshabilitado deja de mostrarse como opción en las pantallas que dependen de él.

### 12.1. Submódulo Carreras

#### 12.1.1. Objetivo

Registrar las carreras profesionales a las que se puede postular.

#### 12.1.2. Procedimiento

1. ingresar a `Mantenedores > Carreras`;
2. buscar por código o nombre para verificar que la carrera no exista;
3. seleccionar `Nueva`;
4. registrar código y nombre;
5. guardar.

#### 12.1.3. Resultado esperado

La carrera queda disponible para habilitarse en las sedes de cada proceso.

Referencia de imagen:
`[Figura SA-21: Módulo de carreras]`

### 12.2. Submódulo Sedes

#### 12.2.1. Objetivo

Registrar los lugares donde se inscribe el postulante: la sede central (por ejemplo `PUCALLPA - CALLERÍA`), las filiales (por ejemplo `AGUAYTÍA`) y las municipalidades con convenio (ver 13.7).

#### 12.2.2. Procedimiento

1. ingresar a `Mantenedores > Sedes`;
2. seleccionar `Nueva` o editar una existente;
3. registrar código, nombre, ubigeo y dirección;
4. elegir el `Tipo`: `SEDE`, `FILIAL` o `CONVENIO` (municipalidad con convenio);
5. revisar el `N° para el registro` (01, 02…): el sistema propone el siguiente libre y no se puede repetir;
6. guardar.

#### 12.2.3. Resultado esperado

La sede queda disponible para registrar sus aulas y configurar sus carreras en la oferta de cada proceso. Su `N° para el registro` forma parte del número de registro de sus inscripciones (ver 16.6.3), y su tipo aparece en la ficha y en la verificación del carnet. Las sedes de tipo `CONVENIO` no se ofrecen en las inscripciones normales ni en el portal: solo en la opción `Por convenio` del asistente (ver 16.3.6). Una municipalidad se registra una sola vez y se reutiliza cada año.

Referencia de imagen:
`[Figura SA-22: Módulo de sedes]`

### 12.3. Submódulo Modalidades

#### 12.3.1. Objetivo

Registrar las modalidades propias del CEPRE-UNU, por ejemplo `ORDINARIO` y `EXTRAORDINARIO O RESERVA`.

#### 12.3.2. Procedimiento

1. ingresar a `Mantenedores > Modalidades`;
2. seleccionar `Nueva` o editar una existente;
3. registrar:
   - código;
   - nombre;
   - descripción;
   - `Aplica a`: `EGRESADOS` (ya terminaron el colegio) o `ESTUDIANTES EN COLEGIO` (están en 4.º o 5.º de secundaria);
4. guardar.

#### 12.3.3. Resultado esperado

La modalidad queda disponible para habilitarse en los procesos. El campo `Aplica a` es el que permite al sistema elegir la modalidad automáticamente según el año de egreso del postulante. Una modalidad sin `Aplica a` no se puede usar en la oferta del proceso.

Referencia de imagen:
`[Figura SA-24: Módulo de modalidades]`

### 12.4. Submódulo Turnos

#### 12.4.1. Objetivo

Registrar los turnos de estudio con su horario, por ejemplo mañana (7:00 a 12:00), tarde (13:00 a 17:00) o noche virtual (17:00 a 22:00).

#### 12.4.2. Procedimiento

1. ingresar a `Mantenedores > Turnos`;
2. seleccionar `Nuevo` o editar uno existente;
3. registrar código, nombre, hora de inicio y hora de fin;
4. guardar.

#### 12.4.3. Resultado esperado

El turno queda disponible para asignar aulas a un proceso. En el asistente, cada sede ofrece solo los turnos donde tiene aulas habilitadas en el proceso: si una filial solo tiene aulas en la mañana, solo se puede inscribir en la mañana.

Las aulas de cada turno se asignan por proceso en `Configuración académica > Aulas por proceso` (ver 13.3): allí se elige el turno, las aulas y la capacidad de cada una. La lista de turnos muestra, para el proceso actual:

- `Aulas 2027-I` (con el nombre del proceso): cuántas aulas habilitadas tiene el turno;
- `Estudiantes`: cuántas inscripciones no anuladas tiene el turno.

En el menú de cada turno, `Lista de estudiantes por aula (Excel)` descarga un Excel con una hoja por aula del turno, de todas las sedes: la sede, el aula (o su enlace, si es virtual), la capacidad y los estudiantes en orden alfabético con su N° de registro, DNI, carrera, estado y una columna para la firma, lista para imprimir. Se genera al momento, así que siempre está al día con los cambios de turno, de aula y las anulaciones. La lista de una sola aula se descarga desde `Aulas por proceso` con `Lista de estudiantes (Excel)`.

Referencia de imagen:
`[Figura SA-28: Módulo de turnos]`

### 12.5. Submódulo Aulas

#### 12.5.1. Objetivo

Registrar las aulas, físicas o virtuales, que luego se asignan a cada proceso y turno.

#### 12.5.2. Procedimiento

1. ingresar a `Mantenedores > Aulas`;
2. seleccionar `Nueva`;
3. elegir la `Sede` a la que pertenece el aula (sede central, filial o municipalidad con convenio) y completar el nombre y el orden;
4. si es un aula física, elegir el lugar y el piso; si las clases son en línea, marcar `Aula virtual` y pegar el `Enlace de la clase` (por ejemplo, de Google Meet o Zoom; se puede agregar después);
5. guardar.

#### 12.5.3. Resultado esperado

El aula queda disponible para asignarse a un proceso. Cada aula es de una sede: solo reciben alumnos de esa sede. El filtro de sede de la lista muestra las aulas de una sola sede. El lugar, el piso y el nombre definen el orden en que el sistema llena las aulas. Las aulas virtuales aparecen como `VIRTUAL` en las listas; el enlace se ve en el detalle de la inscripción y, cuando la inscripción es `APTO`, el postulante lo ve en la consulta del portal (`Entrar a la clase virtual`).

Referencia de imagen:
`[Figura SA-10: Módulo de aulas]`

### 12.6. Submódulo Conceptos de Pago

#### 12.6.1. Objetivo

Registrar los conceptos por los que se cobra al postulante, por ejemplo la inscripción en cuota única o en cuotas.

#### 12.6.2. Procedimiento

1. ingresar a `Mantenedores > Conceptos de Pago`;
2. seleccionar `Nuevo` o editar uno existente;
3. registrar código, nombre, descripción y `Uso`:
   - `Inscripción`: sus reglas aparecen en el paso 1 del asistente y del portal (cuota única, cuotas, becas, exoneraciones);
   - `Cambio de carrera` y `Cambio de turno`: sus reglas cobran esos cambios al editar la postulación (ver 16.11);
   - `Otro pago`: por ejemplo, el duplicado de carnet o la guía; no se usan para inscribir;
4. guardar.

#### 12.6.3. Resultado esperado

El concepto queda disponible para crear reglas de pago en cada proceso. El sistema trae los conceptos `CAMBIO DE CARRERA` y `CAMBIO DE TURNO`.

Referencia de imagen:
`[Figura SA-29: Módulo de conceptos de pago]`

### 12.7. Submódulo Colegios

#### 12.7.1. Objetivo

Gestionar el catálogo de colegios que se usa en el paso de información general.

#### 12.7.2. Procedimiento

1. ingresar a `Mantenedores > Colegios`;
2. buscar por nombre, código modular, nivel o dirección;
3. registrar o corregir el colegio si es necesario:
   - código y código modular;
   - nombre y nivel (por ejemplo, Secundaria o Secundaria de Adultos);
   - tipo de colegio;
   - ubigeo y dirección;
4. guardar.

El catálogo viene del archivo de códigos modulares que entregó el CEPRE (versión 1.8.1). Tiene los colegios de todo el país con su nivel y su distrito. Algunos colegios no tienen tipo (nacional o particular) porque el archivo no lo trae: en la inscripción aparecen con cualquiera de los dos tipos, y se puede completar aquí. El código y el código modular no se pueden repetir; el nombre sí, porque hay colegios distintos con el mismo nombre.

#### 12.7.3. Resultado esperado

El colegio puede encontrarse y seleccionarse durante la inscripción.

Referencia de imagen:
`[Figura SA-11: Módulo de colegios]`

## 13. Módulo Configuración Académica

Este módulo prepara cada proceso antes de abrir las inscripciones. Se repite en cada nuevo proceso, en este orden: procesos, oferta del proceso, aulas, reglas de pago y carnet. Los códigos de Admisión se registran al final.

### 13.1. Submódulo Procesos

#### 13.1.1. Objetivo

Definir el proceso, el periodo en que estará abierto y el corte de año de egreso para las modalidades.

#### 13.1.2. Procedimiento

1. ingresar a `Configuración académica > Procesos`;
2. seleccionar `Nuevo`;
3. registrar:
   - nombre, con el año y el periodo en romanos: `2027-I`, `2027-II` o `2027-III` (si se escribe `2027-2`, el sistema lo guarda como `2027-II`). De él salen los primeros dígitos del código de inscripción;
   - apertura (fecha y hora);
   - cierre (fecha y hora);
   - `Extraordinario desde el año de egreso`;
   - `Código de autorización` (opcional, ver abajo);
4. guardar.

El proceso se crea en estado `HABILITADO`.

**Código de autorización.** Lo define el responsable de la matrícula y solo él lo conoce. Sirve cuando un becado o un exonerado todavía no tiene su resolución o constancia emitida: con el código, la inscripción continúa sin el documento y queda **EN REVISIÓN** hasta que se valide (ver 16.3.5). Se guarda cifrado: nadie puede verlo después, ni siquiera en la base de datos. Al editar el proceso, el campo vacío conserva el código actual; para cambiarlo, se escribe uno nuevo (de 4 a 50 caracteres). Si el proceso no tiene código, la opción no aparece en el asistente.

**Extraordinario desde el año de egreso.** Es el primer año de egreso que postula en la modalidad para `ESTUDIANTES EN COLEGIO` (EXTRAORDINARIO O RESERVA); quien egresó antes es egresado y postula en la modalidad para `EGRESADOS` (ORDINARIO). Por ejemplo, con `2026`: hasta 2025 es ORDINARIO y desde 2026 es EXTRAORDINARIO. El corte sube un año en el proceso siguiente. Si se deja vacío, se usa el año de apertura del proceso; la ayuda del campo muestra el corte que quedará. La lista de procesos lo muestra en la columna `Extraordinario desde` (con `Automático` cuando se dejó vacío). Este año solo **sugiere** la modalidad: en el asistente el personal puede elegir otra (ver 16.6).

#### 13.1.3. Resultado esperado

Las inscripciones solo pueden registrarse entre la apertura y el cierre. Cuando pasa la fecha de cierre, el sistema cambia el proceso a `CERRADO` automáticamente.

Si hay más de un proceso habilitado dentro de su periodo, el sistema usa el de apertura más antigua. Se recomienda no superponer fechas entre procesos.

Referencia de imagen:
`[Figura SA-14: Configuración del proceso]`

### 13.2. Submódulo Oferta del proceso

#### 13.2.1. Objetivo

Definir qué modalidades se abren en el proceso y qué carreras se ofrecen en cada sede para cada modalidad (por ejemplo, una carrera puede ofrecerse en ORDINARIO y no en EXTRAORDINARIO).

#### 13.2.2. Procedimiento

1. ingresar a `Configuración académica > Oferta del proceso`;
2. seleccionar el proceso;
3. marcar las modalidades habilitadas: al menos una para egresados y una para estudiantes en colegio;
4. en cada sede aparece una tabla con las carreras en filas y una columna por cada modalidad habilitada: marcar las casillas de las carreras que se ofrecen en cada modalidad. La casilla de la cabecera de cada columna marca o quita todas las de esa modalidad, y `Marcar todas` y `Quitar todas` lo hacen para toda la sede;
5. seleccionar `Guardar oferta`.

Si el proceso no tiene aulas asignadas, la pantalla lo advierte; desde `Ver aulas por proceso` se puede ir a asignarlas.

Debajo de cada sede, la pantalla muestra los turnos que atiende en el proceso (los que tienen aulas de la sede en `Aulas por proceso`) con sus aulas y su capacidad. Si una sede no tiene aulas, lo advierte: sin aulas, la sede no ofrece turnos. En una municipalidad con convenio, marque sus carreras solo en la modalidad ordinario (ver 13.7).

#### 13.2.3. Resultado esperado

En el paso de postulación solo aparecen las sedes y carreras marcadas para la modalidad del postulante. La modalidad se sugiere sola según el año de egreso y el personal puede cambiarla por otra habilitada.

Referencia de imagen:
`[Figura SA-15: Oferta del proceso]`

### 13.3. Submódulo Aulas por proceso

#### 13.3.1. Objetivo

Definir las aulas disponibles en cada turno del proceso y su capacidad.

#### 13.3.2. Procedimiento

1. ingresar a `Configuración académica > Aulas por proceso`;
2. seleccionar `Asignar aulas`;
3. elegir el proceso, la sede y el turno;
4. marcar las aulas de la sede que se usarán (`Seleccionar todas` y `Limpiar selección` ayudan) y registrar la capacidad de cada una;
5. seleccionar `Asignar aulas`.

La capacidad de un aula ya asignada se cambia desde el listado (`Editar aula asignada`). El listado se puede filtrar por sede. Para cerrar un turno en una sede, deshabilite sus aulas en ese turno. En el menú de cada aula, `Lista de estudiantes (Excel)` descarga la lista del aula para imprimir.

#### 13.3.3. Resultado esperado

Cada sede ofrece los turnos donde tiene aulas. Al guardar una postulación, el sistema asigna la primera aula con cupo de la sede y del turno elegidos. Si no hay ninguna, la postulación no se puede guardar.

**Antes de inscribir en una filial o en una municipalidad con convenio**, registre sus aulas en `Mantenedores > Aulas` y asígnelas aquí a sus turnos.

Referencia de imagen:
`[Figura SA-17: Aulas por proceso]`

### 13.4. Submódulo Reglas de pago

#### 13.4.1. Objetivo

Definir las modalidades de pago del proceso: cuánto se paga, en cuántas cuotas y si se necesita un documento que respalde el beneficio.

#### 13.4.2. Procedimiento

1. ingresar a `Configuración académica > Reglas de pago`;
2. seleccionar `Nuevo` o editar una regla;
3. registrar:
   - proceso;
   - concepto de pago;
   - modalidad (opcional: solo si la regla aplica a una modalidad específica);
   - monto total;
   - número máximo de cuotas y monto mínimo de la primera cuota, si se paga en cuotas;
   - documento requerido, por ejemplo `N° de resolución` o `N° de constancia de RRHH`. Es obligatorio si el monto total es S/ 0: toda exoneración necesita un documento que la sustente. Las reglas de un cambio o de otro pago no piden documento;
   - vigente desde y vigente hasta. `Vigente hasta` es opcional: si se deja vacío, la regla sigue vigente mientras esté habilitada;
4. guardar.

Ejemplos, como en el sistema anterior:

| Modalidad de pago | Monto mínimo para inscribir | Documento requerido |
|---|---|---|
| Cuota única | S/ 500 | — |
| Fraccionado en 2 cuotas | S/ 275 | — |
| Parentesco UNU | S/ 0 | N° de constancia de RRHH |
| Beca académica | S/ 50 (libros) | N° de resolución |
| Media beca | S/ 250 | N° de resolución |

#### 13.4.3. Resultado esperado

En el paso 1 del asistente aparecen las reglas habilitadas y vigentes en la fecha del día. Al inscribir, el sistema verifica que:

- la suma de los pagos marcados alcance el mínimo de la regla (el total, o la primera cuota si se paga en cuotas);
- si la regla pide un documento, se haya ingresado su N° y, en el asistente del personal, subido el documento escaneado.

Se acepta pagar de más (por ejemplo, S/ 501 sobre S/ 500).

**Reglas del cambio de carrera y del cambio de turno.** Se crean como cualquier regla, con el concepto `CAMBIO DE CARRERA` o `CAMBIO DE TURNO`, porque sus fechas suelen ser distintas. Al elegir uno de esos conceptos, el formulario lo indica con el aviso `Regla de un cambio`:

- las fechas `Vigente desde` y `Vigente hasta` son las fechas en que se permite el cambio; fuera de ellas, `Editar postulación` no deja cambiar la carrera o el turno;
- el monto es lo que se cobra por el cambio; con S/ 0, el cambio se permite en esas fechas sin pedir pago;
- la modalidad es opcional: vacía, aplica a todas.

Estas reglas no aparecen en el paso 1 del asistente ni en el portal.

Las reglas de S/ 0 (como Parentesco UNU) no se validan con pagos: aparecen en la opción `Sin costo` del paso 1 y la obligación queda `EXONERADA` (ver 16.3.4). En el portal también se ofrecen, y la inscripción queda en revisión (ver 21.1).

Referencia de imagen:
`[Figura SA-18: Reglas de pago]`

### 13.5. Submódulo Carnet

#### 13.5.1. Objetivo

Registrar los datos fijos que aparecen en todos los carnets.

#### 13.5.2. Procedimiento

1. ingresar a `Configuración académica > Carnet`;
2. registrar el nombre del director y su cargo;
3. registrar la nota al pie del carnet (opcional), por ejemplo "Este carnet es válido exclusivamente para el ingreso al campus universitario.";
4. subir la imagen de la firma y el sello: PNG de hasta 1 MB, de preferencia con fondo transparente;
5. revisar la vista previa de la firma;
6. seleccionar `Guardar`;
7. seleccionar `Ver carnet de muestra (PDF)` para revisar el resultado.

#### 13.5.3. Resultado esperado

Los carnets se generan con la firma, el director, el cargo y la nota configurados.

Referencia de imagen:
`[Figura SA-19: Configuración del carnet]`

### 13.6. Submódulo Códigos de Admisión

#### 13.6.1. Objetivo

Registrar los códigos que entrega la Oficina de Admisión para cada sede, modalidad y carrera del proceso. Admisión los entrega al final del proceso y cambian cada vez, por eso no se usan para inscribir; solo se usan en la exportación de inscritos. Este paso es opcional.

#### 13.6.2. Procedimiento

1. ingresar a `Configuración académica > Códigos de Admisión`;
2. seleccionar el proceso; aparecen las combinaciones de su oferta;
3. registrar los códigos de una de estas dos formas:
   - escribirlos en la tabla y seleccionar `Guardar códigos`;
   - seleccionar `Descargar plantilla`, enviarla a Admisión para que llene solo la columna `CODIGO_ADMISION` sin tocar la columna `CLAVE`, y cargarla con `Cargar plantilla`;
4. si la plantilla tiene filas con errores, el sistema las lista en `Filas de la plantilla que no se cargaron`.

Un código vacío borra el código de esa combinación.

#### 13.6.3. Resultado esperado

La exportación de inscritos con el formato CEPRE lleva los códigos de Admisión. Sin código, lleva el nombre de la sede o de la carrera. Cada municipalidad con convenio es una sede, así que tiene sus propios códigos y Admisión identifica a sus alumnos.

Referencia de imagen:
`[Figura SA-20: Códigos de Admisión]`

### 13.7. Submódulo Convenios

#### 13.7.1. Objetivo

Registrar los convenios con municipalidades (por ejemplo, Campo Verde, Neshuya o Padre Abad) en cada proceso. Los alumnos de un convenio no pagan por su cuenta: paga la municipalidad. Cada convenio tiene un cupo de alumnos (100 por defecto) que se amplía con una adenda.

#### 13.7.2. Procedimiento

Una sola vez por municipalidad:

1. en `Mantenedores > Sedes`, crear la municipalidad con el tipo `CONVENIO` (por ejemplo, `CONVENIO MUNICIPALIDAD DE CAMPO VERDE`);
2. en `Mantenedores > Aulas`, registrar sus aulas con esa sede.

En cada proceso:

1. en `Configuración académica > Aulas por proceso`, asignar las aulas de la municipalidad a sus turnos;
2. en `Oferta del proceso`, marcar sus carreras solo en la modalidad ordinario;
3. ingresar a `Configuración académica > Convenios` y elegir el proceso;
4. seleccionar `Nuevo convenio` y registrar la municipalidad, el `N° de convenio` y el `Cupo de alumnos`;
5. si el convenio inscribe en fechas distintas a las del proceso, registrar `Inscripción desde` y `Inscripción hasta`; si se dejan vacías, valen las del proceso;
6. guardar.

Si firman una adenda, editar el convenio y aumentar el cupo. El cupo no puede quedar por debajo de los alumnos ya inscritos. Un convenio con alumnos no se puede eliminar, pero sí deshabilitar.

#### 13.7.3. Resultado esperado

La lista muestra cada municipalidad con su N° de convenio, los inscritos frente al cupo y las fechas. El convenio aparece en la opción `Por convenio` del asistente (ver 16.3.6) mientras esté habilitado, en fechas y con cupo. Al llegar al cupo, el sistema no deja inscribir más alumnos y avisa que se necesita una adenda.

Referencia de imagen:
`[Figura SA-30: Convenios]`

## 14. Manual del perfil Gestor de Inscripciones CEPRE

El perfil `Gestor de Inscripciones CEPRE` está orientado a la operación diaria: registrar los pagos, inscribir, revisar las inscripciones del portal y entregar la ficha y el carnet.

Los módulos que utiliza son:

1. Pagos.
2. Inscripciones.
3. Fotos.
4. Validar pagos.
5. Reportes.

## 15. Módulo Pagos

### 15.1. Objetivo

Registrar en el sistema los pagos de los postulantes antes de inscribirlos. Cada pago queda:

- `LIBRE`: todavía no se usó en ninguna inscripción;
- `REGISTRADO`: ya se usó en una inscripción o en una cuota y no puede volver a usarse.

Esta tarea debe hacerse antes de inscribir: si el pago no está en el sistema, no aparecerá en el paso 1 del asistente ni en el portal.

### 15.2. Importar el TXT del banco

1. ingresar a `Inscripciones > Pagos` y seleccionar `Importaciones TXT`;
2. seleccionar `Importar TXT` y elegir el archivo del banco (máximo 5 MB);
3. revisar la `Revisión del TXT bancario`:
   - datos de la cabecera;
   - registros y monto leídos frente a los que reporta el banco;
   - `Pagos duplicados`, si los hay, con su motivo;
   - `Primeras operaciones` del archivo;
4. si todo es correcto, `Confirmar importación`; si no, `Cancelar` (o `Entendido` cuando el archivo tiene errores).

El sistema valida que:

- el archivo tenga cabecera (línea `01`), detalle y cierre (línea `03`);
- la cantidad de registros y el monto total coincidan con el cierre;
- el archivo no se haya importado antes;
- el archivo no tenga observaciones.

La lista de importaciones se busca por archivo y se filtra por estado (`Pendiente`, `Procesado`, `Observado`). En el menú de cada importación, `Ver pagos del lote` muestra sus pagos.

Los pagos del TXT se registran con la ubicación configurada, la cuenta donde el banco recauda los pagos (por defecto `RECAUDACIÓN BBVA N° 13248`). La ubicación se guarda en cada pago y se imprime en la tabla de pagos de la ficha de matrícula. La `Revisión del TXT bancario` indica con qué ubicación se registrarán los pagos. Para cambiarla, por ejemplo si cambia la cuenta recaudadora:

1. en `Importaciones TXT`, seleccionar `Ubicación del TXT` (requiere el permiso para editar pagos);
2. escribir la nueva ubicación y seleccionar `Guardar`.

Solo cambian los próximos TXT: los pagos ya importados conservan su ubicación. Los pagos manuales usan la ubicación que se elige al registrarlos (ver 15.3).

### 15.3. Registrar un pago manual

Se usa para pagos que no llegan en el TXT: los hechos en la caja de Admisión, en Posgrado o en otra cuenta de la UNU. El importe debe ser mayor a 0: los exonerados (Parentesco UNU) no registran un pago, se inscriben con la opción `Sin costo` del asistente (ver 16.3.4).

1. ingresar a `Inscripciones > Pagos`;
2. seleccionar `Registrar pago`; el formulario se abre en un panel a la derecha;
3. registrar:
   - DNI del postulante;
   - N° de operación o de recibo;
   - fecha;
   - importe (S/);
   - ubicación: `ADMISIÓN`, `POSGRADO` u `OTRA CUENTA UNU`;
   - referencia y observación, si corresponde;
4. seleccionar `Guardar`. Si falta un dato, el campo se marca en rojo con su mensaje.

En la lista se busca por DNI, operación o referencia, se filtra por estado (`LIBRE`, `REGISTRADO`, `OBSERVADO`) y se descarga con `Excel`.

### 15.4. Asociar pagos pendientes

Después de importar un TXT, la acción `Asociar pendientes` del menú de la importación asocia automáticamente los pagos libres a las inscripciones que ya tienen saldo por pagar (cuotas siguientes). Para cada pago busca, por DNI, una obligación con saldo. El sistema pide confirmar y, al terminar, informa cuántos pagos se asociaron y cuántos se omitieron.

**Pagos que faltan asociar (validación manual):**

1. en el menú de la importación, seleccionar `Ver pagos del lote`; el panel indica cuántos pagos siguen libres;
2. en el pago libre, seleccionar `Asociar`;
3. buscar la inscripción por código, DNI o nombre (la búsqueda empieza con el DNI del pago) y elegirla; se muestra su saldo;
4. si el DNI del pago no es el del postulante (por ejemplo, pagó el padre con su DNI), el sistema lo advierte y pide el `Motivo` (mínimo 10 caracteres). Asociarlo solo si se comprobó con el voucher;
5. seleccionar `Asociar pago`.

El pago pasa a `REGISTRADO` y se descuenta del saldo; si con él se completa el total, la inscripción queda `APTO`. El motivo queda guardado en la validación del pago.

### 15.5. Eliminar pagos subidos por error

Solo se eliminan los pagos `LIBRES`, que todavía no se usaron en una inscripción. Los `REGISTRADOS` no se pueden eliminar: si uno está mal, se anota en su observación (`Editar observación`).

**Un archivo TXT completo** (por ejemplo, un TXT de pagos antiguos o del periodo equivocado):

1. ingresar a `Inscripciones > Pagos` y seleccionar `Importaciones TXT`;
2. en el menú del archivo, seleccionar `Eliminar lote`. La opción solo aparece si todos sus pagos siguen libres;
3. confirmar en el diálogo, que indica cuántos pagos y qué monto se eliminan.

Se eliminan el archivo y todos sus pagos. Después se puede volver a importar el mismo TXT o el correcto. Si alguno de sus pagos ya se usó en una inscripción, el lote no se elimina; sus pagos libres se pueden eliminar uno por uno.

**Un solo pago:** en `Inscripciones > Pagos`, en el menú del pago `LIBRE`, seleccionar `Eliminar` y confirmar. Sirve para los pagos del TXT y para los registrados a mano.

### 15.6. Corregir el DNI de un pago

Si el alumno pagó con un DNI equivocado o con el de un familiar (por ejemplo, el de su madre), el pago no aparece con su DNI en el paso 1 del asistente, en el portal ni en `Asociar pendientes`. Para corregirlo:

1. ingresar a `Inscripciones > Pagos` y buscar el pago por el DNI con que se pagó o por el número de operación;
2. en el menú del pago, seleccionar `Corregir DNI`. La opción aparece en los pagos del TXT que siguen `LIBRES`;
3. escribir el `DNI correcto del postulante` y el `Motivo` (mínimo 10 caracteres; por ejemplo, pagó con el DNI de su madre y presentó el voucher);
4. seleccionar `Corregir DNI`.

Solo cambia el DNI: la fecha, la operación, el importe y el depositante quedan como llegaron del banco. El motivo queda en la observación del pago, y debajo del DNI corregido se muestra `DNI del banco`, también en `Ver pagos del lote`. El pago se encuentra buscando cualquiera de los dos DNI. Si se corrigió por error, se vuelve a corregir con el DNI del banco.

Los pagos registrados a mano se corrigen con `Editar` mientras siguen libres. Los `REGISTRADOS` ya no cambian de DNI. Para asociar un pago con otro DNI a una cuota con saldo, también se puede usar `Asociar` con un motivo (ver 15.4).

### 15.7. Resultado esperado

Los pagos quedan en el sistema como `LIBRES`, listos para usarse en el paso 1 del asistente, en el portal o en `Validar pagos`.

Referencias de imagen:
`[Figura GI-01: Importación del TXT del banco]`
`[Figura GI-02: Registro de pago manual]`
`[Figura GI-03: Lista de pagos libres y registrados]`

## 16. Módulo Inscripciones

Este módulo permite registrar inscripciones, revisar las del portal, consultar el detalle y entregar la ficha y el carnet.

### 16.1. Listado de inscripciones

#### 16.1.1. Objetivo

Consultar y gestionar las inscripciones registradas.

#### 16.1.2. Procedimiento

1. ingresar a `Inscripciones > Inscripciones`;
2. revisar los indicadores: `Total` (con cuántos son `NO APTO`), `Aptos`, `Pago pendiente` y `Anuladas`;
3. buscar por código, DNI, apellidos o carrera (la tecla `/` lleva al buscador y `Esc` lo limpia);
4. filtrar por proceso y por `Estado` (`Apto`, `No apto` o `Anulado`); `Más filtros` agrega modalidad, sede, turno, aula y estado del pago. Los filtros aplicados se resaltan en azul;
5. si hay inscripciones del portal por aprobar, el aviso `En revisión (N)` tiene el botón `Ver solo en revisión`;
6. en el menú de cada fila (los tres puntos), elegir la acción:
   - `Ver detalle`;
   - `Continuar registro`, en las que quedaron a medio registrar;
   - `Aprobar revisión`, en las que están en revisión;
   - `Validar pago`, cuando tiene saldo por pagar;
   - `Corregir datos personales`, en las que no están anuladas (ver 16.12);
   - `Editar postulación`, en las que no están anuladas (ver 16.11);
   - `Asignar aula`;
   - `Ficha (PDF)` (no aparece en las anuladas);
   - `Carnet (PDF)` (en las `APTO` y en las `NO APTO` que ya pagaron la primera cuota);
   - `Anular` (no aparece en las anuladas).

El estado de cada inscripción se muestra como `APTO` (pagó el total y está habilitada), `NO APTO` (le falta completar el pago, por ejemplo la segunda cuota) o `ANULADO`; las del portal o las que esperan un documento muestran además `En revisión`.

Cada fila muestra la foto del postulante; si no tiene foto, sus iniciales. Al pie de la tabla se elige cuántas filas ver por página y se cambia de página.

Desde el listado también se puede:

- `Nueva inscripción`;
- `Excel`, con los filtros aplicados;
- `Drive`: actualiza al momento las hojas `DATA` y `PAGOS` y las fotos del proceso en el Drive de CEPRE UNU virtual, que usa el buscador de estudiantes. El sistema también lo hace solo cada 10 minutos. Los datos de los alumnos se corrigen en el sistema: en la hoja `DATA` se reescriben en cada sincronización, mientras que las columnas de la asistencia se conservan. Al pasar el mouse muestra la última sincronización. El botón aparece solo cuando soporte técnico la configuró (manual de instalación, 6.16.11);
- `Carnets`: un PDF con el carnet de todas las inscripciones que cumplen los filtros y tienen carnet (`APTO`, o `NO APTO` con la primera cuota pagada), uno por página.

#### 16.1.3. Resultado esperado

El usuario localiza cualquier inscripción, conoce su estado y accede a sus acciones.

Referencia de imagen:
`[Figura GI-04: Listado general de inscripciones]`

### 16.2. Nueva inscripción

La nueva inscripción se registra en un asistente de 4 pasos. **Primero se valida el pago**: sin un pago libre que alcance el mínimo no se puede continuar.

Referencia de imagen:
`[Figura GI-05: Inicio del asistente de inscripción]`

### 16.3. Paso 1 - Validación de pago

#### 16.3.1. Objetivo

Encontrar los pagos libres del postulante y elegir la modalidad de pago. Si el proceso tiene modalidades sin costo o convenios, arriba aparecen las opciones `Con pago` (la habitual), `Sin costo` (exonerados con documento, ver 16.3.4) y `Por convenio` (alumnos de una municipalidad, ver 16.3.6).

#### 16.3.2. Procedimiento

1. registrar el DNI o CE del postulante y el N° de operación;
2. seleccionar `Verificar pago`:
   - si no hay un pago libre con esos datos, aparece el aviso `No encontramos un pago libre con esos datos` con lo que hay que revisar;
   - si lo hay, se listan en `Pagos libres del postulante` todos los pagos libres de ese DNI, con el buscado ya marcado;
3. marcar los pagos que se usan para esta inscripción (se suman);
4. seleccionar la modalidad de pago;
5. si la modalidad pide un documento (por ejemplo, N° de resolución), registrar su N° y subir el documento escaneado en `Resolución escaneada` (PDF, JPG o PNG de hasta 5 MB);
6. revisar el aviso `Marcado S/ … de un mínimo de S/ …`;
7. seleccionar `Validar y continuar`.

#### 16.3.3. Resultado esperado

Si lo marcado alcanza el mínimo, el asistente pasa al paso 2. Los pagos quedan `REGISTRADOS` recién al terminar la inscripción. Si lo marcado no cubre el total (por ejemplo, solo la primera cuota), el aviso lo indica: la inscripción quedará `NO APTO` hasta completar el pago.

Si el pago no aparece (aviso `No encontramos un pago libre con esos datos`):

- verificar que el TXT del día esté importado o que el pago manual esté registrado;
- verificar que el DNI del pago sea el del postulante;
- verificar que el pago no esté ya `REGISTRADO` en otra inscripción.

Referencia de imagen:
`[Figura GI-06: Paso 1 - Validación de pago]`

#### 16.3.4. Exonerados: opción `Sin costo` (Parentesco UNU)

Los hijos de trabajadores de la UNU con constancia de parentesco de RRHH no pagan (modalidad `PARENTESCO UNU`, S/ 0). No se registra ningún pago en `Pagos`: la constancia es el sustento.

1. revisar la constancia original: que el hijo que figura sea el postulante y que la firme la Unidad de Recursos Humanos;
2. escanearla (por ejemplo, con el celular) en PDF o foto;
3. en el paso 1, elegir `Sin costo`; la modalidad `PARENTESCO UNU | S/ 0.00` se elige sola si es la única;
4. registrar el DNI o CE del postulante y el `N° DE CONSTANCIA` (por ejemplo, `020-2026`);
5. en `Constancia escaneada`, seleccionar `Elegir archivo` y subir el documento; el campo muestra el nombre del archivo y el botón `Cambiar`;
6. seleccionar `Validar y continuar` y completar los pasos 2 a 4.

Resultado: la inscripción queda `APTO` con el pago `EXONERADO` (S/ 0) y la constancia guardada; se ve en el detalle de la inscripción (ver 16.7). La ficha de matrícula muestra `EXONERADO: NO REQUIERE PAGO.` y el N° de constancia.

Controles del sistema:

- sin la constancia escaneada no se puede continuar;
- un mismo N° de constancia no se puede usar para dos postulantes distintos (el mismo postulante sí puede usarlo en otro proceso);
- en el portal el postulante también puede elegir `Sin costo` y sube su constancia escaneada (ver 21.1): su inscripción queda **EN REVISIÓN** y el personal verifica la constancia original antes de aprobarla; si no se verifica, se anula;
- el documento se guarda en una carpeta privada del servidor (`storage/app/private/beneficios/{proceso}`), no es público.

#### 16.3.5. Documento aún no emitido: código de autorización

A veces la resolución de una beca o la constancia de parentesco todavía no está emitida cuando el postulante viene a inscribirse. Si el proceso tiene `Código de autorización` (ver 13.1), el responsable de la matrícula puede dejarlo continuar:

1. en el paso 1, elegir la modalidad de pago que pide el documento (por ejemplo, `BECA ACADÉMICA` o, con `Sin costo`, `PARENTESCO UNU`);
2. marcar `La resolución aún no está emitida` (o `La constancia aún no está emitida`);
3. el responsable escribe el `Código de autorización` (el campo lo oculta mientras se escribe);
4. seleccionar `Validar y continuar` y completar los pasos 2 a 4.

Resultado: la inscripción se registra sin el N° ni el documento y queda **EN REVISIÓN**. Cuando la resolución o constancia se emita, se registra su N° y se sube el escaneado en el detalle (`Subir`, ver 16.7) y luego se usa `Aprobar revisión` (ver 16.8). Sin el documento, la revisión no se puede aprobar.

Controles del sistema:

- si el código no es correcto, no se continúa; hay un límite de intentos por minuto;
- el código no se muestra ni se guarda en la inscripción;
- en el portal funciona igual, con el código que da el responsable de la matrícula al postulante, bajo su supervisión.

#### 16.3.6. Alumnos de un convenio: opción `Por convenio`

Los alumnos de una municipalidad con convenio (ver 13.7) no pagan: paga la municipalidad. Solo el personal del CEPRE los inscribe; el portal no muestra los convenios.

1. en el paso 1, elegir `Por convenio`;
2. elegir el `Convenio`: la lista muestra cada municipalidad con sus inscritos y su cupo (si el proceso tiene un solo convenio, se elige solo);
3. registrar el DNI o CE del alumno;
4. si el alumno presentó los requisitos del convenio (certificado de estudios de 4.° y 5.° de secundaria en un colegio del distrito y constancia de morador), marcar `Presentó los requisitos del convenio`;
5. seleccionar `Validar y continuar` y completar los pasos 2 a 4. En el paso 4 la sede queda fija en la municipalidad: solo se eligen la carrera y el turno del convenio.

Resultado:

- con los requisitos, la inscripción queda `APTO`; sin ellos, queda `NO APTO` y **EN REVISIÓN**. Cuando el alumno los presente, verifíquelos y use `Aprobar revisión` en el detalle (ver 16.8): la inscripción pasa a `APTO`;
- no se crea ningún pago: en los listados el pago figura como `CONVENIO`;
- el número de registro lleva el `N° para el registro` de la municipalidad.

Controles del sistema:

- el convenio debe estar habilitado y dentro de sus fechas;
- si el convenio llegó a su cupo, no se puede continuar: el aviso indica que se necesita una adenda que amplíe el cupo (ver 13.7). El cupo se vuelve a comprobar al registrar, así dos inscripciones a la vez no lo pasan;
- el convenio solo admite la modalidad ordinario: si por el año de egreso corresponde otra modalidad, el paso 4 muestra `El convenio solo admite la modalidad ordinario` y no ofrece carreras;
- para pasar a un alumno de un convenio a la sede central o al revés, se anula la inscripción y se vuelve a inscribir (en la sede central, con su pago).

### 16.4. Paso 2 - Información personal

#### 16.4.1. Objetivo

Registrar o recuperar los datos del postulante.

#### 16.4.2. Procedimiento

1. si el DNI ya está registrado, el sistema carga sus datos automáticamente; si no, se pueden buscar con `Buscar datos` en RENIEC (cuando el servicio está configurado) o escribirlos;
2. completar o verificar:
   - tipo y número de documento (si el número tiene 8 dígitos, el tipo DNI se elige solo);
   - apellidos y nombres (con las opciones `Solo un apellido` y `Tiene apellido de casado(a)`);
   - fecha de nacimiento, sexo y estado civil;
   - país de nacimiento, nacionalidad, ubigeo de nacimiento y de domicilio (al abrir el buscador se ofrecen los distritos de Ucayali; se puede escribir el distrito, la provincia o el código; la lista es la oficial del RENIEC, con los mismos códigos del DNI), y dirección;
   - celular, teléfono y correo electrónico;
   - nombre completo y celular del apoderado (ambos celulares con 9 dígitos y empezando en 9);
   - identidad étnica (opcional) y lengua materna: `CASTELLANO`, `NATIVA` (se elige la lengua nativa) o `EXTRANJERA` (se elige la lengua extranjera); por ejemplo, un postulante mestizo cuya lengua materna es el castellano marca `MESTIZO` y `CASTELLANO`;
   - discapacidad, si corresponde;
3. seleccionar `Guardar y continuar`.

#### 16.4.3. Resultado esperado

Los datos de la persona quedan registrados o actualizados.

Referencia de imagen:
`[Figura GI-07: Paso 2 - Información personal]`

### 16.5. Paso 3 - Información general

#### 16.5.1. Objetivo

Registrar el colegio y el año de egreso, del que depende la modalidad.

#### 16.5.2. Procedimiento

1. registrar el año de egreso de secundaria;
2. seleccionar el país y el tipo de colegio;
3. buscar y seleccionar el colegio por nombre o código modular (si es del extranjero, escribir su nombre). Debajo de cada resultado aparece su nivel: hay colegios con el mismo nombre en varios niveles, como la secundaria y la de adultos;
4. registrar las veces que postuló a la UNU y a otras universidades;
5. añadir una observación si corresponde;
6. seleccionar `Guardar y continuar`.

#### 16.5.3. Resultado esperado

El sistema determina la modalidad según el año de egreso y el corte del proceso (ver 13.1).

Referencia de imagen:
`[Figura GI-08: Paso 3 - Información general]`

### 16.6. Paso 4 - Postulación

#### 16.6.1. Objetivo

Elegir sede, carrera y turno, revisar el resumen y registrar la inscripción.

#### 16.6.2. Procedimiento

1. revisar la `Modalidad`: viene sugerida según el año de egreso. Si el caso lo amerita (por ejemplo, un colegio que termina en otra fecha), se puede elegir otra modalidad habilitada; el sistema avisa que se eligió a mano y muestra las carreras de esa modalidad. En el portal la modalidad no se puede cambiar;
2. seleccionar la sede, la carrera profesional y el turno. Cada sede ofrece solo los turnos donde tiene aulas; al cambiar de sede se quita el turno si la nueva sede no lo atiende. Las municipalidades con convenio no aparecen aquí: se inscriben con `Por convenio` (ver 16.3.6);
3. revisar la foto del postulante en la ficha de la columna izquierda (ver 16.6.4);
4. revisar el resumen de todos los datos y marcar `Confirmo que los datos son correctos`;
5. seleccionar `Registrar inscripción`.

Si el postulante ya tiene una inscripción en el mismo proceso, el sistema avisa y permite decidir si continuar.

#### 16.6.3. Resultado esperado

La inscripción queda registrada con:

- un N° de registro con el año, el periodo, el número de la sede y un correlativo propio de la sede: por ejemplo, `262010001` es del 2026-II, de la sede `01` y el primero de esa sede. Las inscripciones registradas antes de la versión 1.8 conservan su número;
- un aula de su sede asignada automáticamente;
- los pagos marcados en estado `REGISTRADO`;
- estado `APTO` si lo pagado cubre el total de la regla; con solo la primera cuota, `NO APTO` hasta registrar el pago que lo completa.

Al terminar, el sistema muestra el detalle de la inscripción, desde donde se pueden abrir la ficha y el carnet (también con solo la primera cuota pagada).

Referencia de imagen:
`[Figura GI-09: Paso 4 - Postulación]`

#### 16.6.4. Foto del postulante en el asistente

Desde el paso 2, cuando ya se conoce el DNI, la columna izquierda muestra la ficha del postulante con su nombre, DNI y foto, como la revisión fotográfica del sistema anterior:

- si la foto ya se subió en `Fotos` con ese DNI, aparece sola, con la marca `Foto registrada`;
- si falta, se puede subir ahí mismo con `Subir foto` (o reemplazarla con `Cambiar foto`); queda guardada por DNI para la ficha y el carnet;
- en el portal, el postulante ve su foto si ya está registrada, pero no puede subirla.

### 16.7. Detalle de inscripción

#### 16.7.1. Objetivo

Revisar en una sola pantalla toda la información del postulante.

#### 16.7.2. Procedimiento

1. en el listado, seleccionar `Ver detalle` (o hacer clic en el código de la inscripción);
2. revisar:
   - código, estado, origen, proceso, `N° registro Drive` y fecha. El `N° registro Drive` es el correlativo 1, 2, 3… de la inscripción en su proceso, el que va en `NRO_REG` de la hoja `DATA` del Drive; lo asigna el sistema al registrarla y no cambia aunque se anulen otras;
   - `Datos del postulante` y `Postulación`, con el aula asignada y, si el aula es virtual, el `Enlace de la clase`;
   - `Pago`: lo pagado frente al total, las obligaciones y sus pagos;
   - si la modalidad pide un documento, su N° y `Ver constancia` o `Ver resolución`, que abre el documento escaneado en otra pestaña. Si falta, aparece `Falta … escaneada`;
3. usar `Ficha` y `Carnet` para abrir los documentos;
4. si la inscripción está en revisión, usar `Aprobar revisión`;
5. si tiene saldo, `Validar un pago` lleva a la pantalla de validación con la inscripción ya buscada;
6. `Corregir datos` corrige los nombres, el DNI y los demás datos del postulante (ver 16.12), y `Editar postulación` cambia la sede, la carrera o el turno (ver 16.11). Las correcciones y los cambios hechos aparecen en `Historial de cambios`;
7. con permiso para editar inscripciones, `Subir` (o `Reemplazar`) en el bloque del documento abre un diálogo para subir la constancia o resolución escaneada y, si hace falta, corregir su N°.

#### 16.7.3. Resultado esperado

El usuario verifica integralmente la inscripción.

Referencia de imagen:
`[Figura GI-10: Detalle de inscripción]`

### 16.8. Revisión de las inscripciones del portal

#### 16.8.1. Objetivo

Aprobar las inscripciones que los postulantes registraron en el portal (ver sección 21).

#### 16.8.2. Procedimiento

1. en el listado, en el aviso `En revisión (N)`, seleccionar `Ver solo en revisión` (también se llega desde `Para atender` en el inicio);
2. abrir cada inscripción con `Ver detalle` y verificar los datos y el pago;
3. si es una beca (`N° DE RESOLUCIÓN`) o un exonerado (`N° DE CONSTANCIA`, pago `EXONERADO`), pedir el documento original al postulante y compararlo con el escaneado que subió (`Ver constancia` o `Ver resolución`): que sea suyo y que el N° coincida. Si el escaneado está mal o falta, subirlo con `Reemplazar` o `Subir` (ver 16.7). Sin documento, `Aprobar revisión` muestra el aviso `Antes de aprobar, suba la … escaneada en el detalle de la inscripción.`;
4. si todo está bien, seleccionar `Aprobar revisión`;
5. si no corresponde o el documento no se verifica, seleccionar `Anular` y registrar el motivo. El portal advierte al postulante que una inscripción no verificada se anula.

#### 16.8.3. Resultado esperado

Al aprobarla, la inscripción deja de estar en revisión y queda `APTO` si ya pagó el total; si solo pagó la primera cuota, queda `NO APTO` hasta completar el pago. Una inscripción por convenio en revisión espera los requisitos del convenio (el detalle muestra `Faltan los requisitos del convenio`): al aprobarla queda `APTO`. Cuando la inscripción queda `APTO`, el postulante puede descargar su carnet desde el portal.

Referencia de imagen:
`[Figura GI-11: Inscripciones en revisión]`

### 16.9. Anular una inscripción

1. en el menú de la fila, seleccionar `Anular`;
2. registrar el `Motivo de anulación` (mínimo 10 caracteres);
3. seleccionar `Anular` para confirmar.

Se anulan inscripciones `APTO`, `NO APTO` (por ejemplo, si el alumno se retira sin completar el pago) o en revisión. Al anular, el cupo del aula se libera y el carnet pasa a figurar como `NO VÁLIDO` en la verificación del QR.

### 16.10. Asignar o cambiar el aula

1. en el menú de la fila, seleccionar `Asignar aula`;
2. elegir un aula habilitada del mismo proceso y turno; el sistema muestra cuántos inscritos tiene cada una y marca en rojo las llenas;
3. seleccionar `Asignar aula`.

### 16.11. Editar la postulación (año de egreso, modalidad, sede, carrera o turno)

Sirve para cambios puntuales que pide el postulante después de inscribirse, por ejemplo pasar al turno tarde o cambiar de carrera, y para corregir el año de egreso si se registró mal. Requiere el permiso de editar inscripciones.

1. en el menú de la fila o en el detalle, seleccionar `Editar postulación`;
2. si el año de egreso está mal, corregirlo en `Año de egreso`. El sistema propone la `Modalidad` que corresponde, como en el alta (ver 13.1): `ORDINARIO` para quien ya terminó la secundaria y `EXTRAORDINARIO O RESERVA` para quien aún está en el colegio. Si el caso lo amerita, se puede elegir otra modalidad habilitada en el proceso; la pantalla avisa `Modalidad elegida manualmente`. Un alumno de un convenio solo puede tener la modalidad de egresados. Corregir el año o la modalidad no se cobra;
3. elegir la nueva sede, carrera o turno. Las carreras son las de la modalidad elegida: si la nueva modalidad no ofrece la carrera actual en la sede actual, hay que elegir otra, y ese cambio no se cobra porque lo impone la corrección (la pantalla avisa `El cambio de carrera es sin costo`). Si la nueva modalidad sí ofrece la carrera actual y se elige otra, es un cambio de carrera real y se cobra. Solo se ofrecen las carreras habilitadas en esa sede del proceso y los turnos donde la sede tiene aulas, cada uno con sus cupos libres (los turnos sin cupo no se pueden elegir). Un alumno de un convenio solo cambia de carrera o de turno dentro de su municipalidad, y una inscripción normal no puede pasar a una municipalidad con convenio;
4. si cambia la carrera o el turno, elegir el pago de cada cambio en `Pago del cambio de carrera` y `Pago del cambio de turno`. La ayuda del campo muestra el monto de la regla y hasta cuándo se permite; solo se ofrecen los pagos libres del DNI del postulante que alcanzan el monto;
5. seleccionar `Revisar y confirmar`;
6. revisar el cambio (antes → después) y los pagos, escribir el `Motivo del cambio` (mínimo 10 caracteres) y seleccionar `Confirmar cambio`;
7. volver a imprimir la ficha y el carnet.

**Cobro de los cambios.** El cambio de carrera y el de turno se cobran por separado, cada uno con su regla de pago (ver 13.4):

- sin una regla vigente en la fecha del día, la pantalla muestra `El cambio de … no está habilitado` y no deja guardar;
- si el postulante no tiene un pago libre que alcance el monto, aparece `Falta el pago del cambio`: hay que importar el TXT del banco o registrar el pago manual (ver 15) y volver a la pantalla;
- si cambian la carrera y el turno a la vez, se necesitan dos pagos distintos;
- el pago queda `REGISTRADO` en una obligación aparte (`CAMBIO DE CARRERA` o `CAMBIO DE TURNO`), visible en el bloque `Pago` del detalle, y no cambia el estado de la inscripción;
- con una regla de S/ 0, el cambio se permite en sus fechas sin pago;
- el cambio de solo la sede no se cobra, ni la corrección del año de egreso o de la modalidad;
- tampoco se cobra la nueva carrera cuando la nueva modalidad no ofrece la carrera actual en la sede actual: el historial lo registra como `Sin costo`.

Si cambia el turno, se libera el aula y se asigna una con cupo del nuevo turno; si ninguna tiene cupo, no se guarda nada (tampoco se usa el pago). Si cambia la modalidad, los pagos registrados se mantienen. Cada cambio queda en el `Historial de cambios` del detalle, con la fecha, el usuario, el motivo y el pago usado. Las inscripciones anuladas no se pueden editar.

### 16.12. Corregir los datos personales (nombres, DNI y otros)

Sirve para corregir los datos del postulante que se registraron mal: apellidos, nombres, tipo y número de documento, nacimiento, contacto, apoderado y perfil complementario. Requiere el permiso de editar inscripciones. Las inscripciones anuladas no se pueden corregir.

1. en el detalle, seleccionar `Corregir datos` (o, en el menú de la fila, `Corregir datos personales`);
2. corregir los datos que estén mal. Con DNI, `Consultar RENIEC` trae los apellidos y nombres tal como figuran en el documento; revisarlos antes de guardar. Los nombres se guardan en mayúsculas y con un solo espacio entre palabras;
3. seleccionar `Revisar y confirmar`;
4. revisar los datos que cambian (antes → después), escribir el `Motivo de la corrección` (mínimo 10 caracteres) y seleccionar `Confirmar corrección`;
5. volver a imprimir la ficha y el carnet.

Los datos son de la persona: si el postulante tiene inscripciones en otros procesos, la corrección también se ve en ellas. Cada corrección queda en el `Historial de cambios` del detalle, con la fecha, el usuario, los datos cambiados y el motivo.

**Corregir el DNI.** La inscripción conserva su código, su aula y sus pagos (el pago del banco sigue mostrando el DNI con el que se pagó). Además:

- la foto pasa al documento nuevo, salvo que ese documento ya tenga una foto: en ese caso se mantiene la que tenía;
- si el DNI correcto ya estaba registrado, por ejemplo de un proceso anterior, la inscripción pasa a ese registro y sus datos se actualizan con los del formulario; la pantalla lo avisa al escribir el DNI;
- si el DNI correcto ya tiene una inscripción en el mismo proceso, la pantalla lo avisa en rojo y no deja guardar: primero hay que anular la inscripción que sobra (ver 16.9);
- si el DNI equivocado tiene inscripciones en otros procesos, esas se quedan con él y solo esta inscripción pasa al DNI correcto;
- en la siguiente sincronización con el Drive, la fila del alumno en la hoja `DATA` cambia al DNI nuevo con su asistencia, y su foto en `FOTOS` se renombra (ver `CONFIGURACION_DRIVE_CEPRE.md`).

`Continuar registro` no cambia el documento de una inscripción ya registrada: el campo aparece bloqueado y se corrige desde esta pantalla.

## 17. Módulo Fotos

### 17.1. Objetivo

Registrar las fotos de los postulantes para la ficha y el carnet. La foto se guarda por DNI y sirve para todos los procesos.

### 17.2. Subir fotos en lote

1. ingresar a `Inscripciones > Fotos`;
2. seleccionar `Subir fotos`;
3. elegir los archivos: JPG o PNG, hasta 2 MB cada uno y hasta 50 por vez, nombrados con el DNI (por ejemplo `47940211.jpg`);
4. revisar el DNI que el sistema leyó de cada nombre y corregirlo si hace falta (cada archivo se puede quitar de la lista);
5. seleccionar `Guardar N foto(s)`.

Si una foto ya existe, se reemplaza. El sistema recorta y ajusta cada foto al tamaño del carnet (300 × 400 px).

También se puede subir la foto de un postulante desde la ficha lateral del asistente, a partir del paso 2 (ver 16.6.4).

### 17.3. Consultar, eliminar y exportar

- el filtro de proceso muestra las fotos de los inscritos en ese proceso (`Todos los procesos` muestra todas);
- `Buscar por DNI` ubica una foto;
- cada foto puede eliminarse; el sistema pide confirmar;
- `Descargar ZIP` descarga las fotos del proceso, nombradas `DNI.jpg`, para la imprenta.

La foto también se muestra en el listado de inscripciones y en las últimas inscripciones del inicio.

### 17.4. Resultado esperado

La ficha y el carnet salen con la foto del postulante. Sin foto, salen con el recuadro vacío.

Referencia de imagen:
`[Figura GI-12: Módulo de fotos]`

## 18. Ficha de matrícula y carnet

### 18.1. Ficha de matrícula

Es un PDF A4 con:

- el logo, el proceso, la foto y el N° de registro (código de inscripción);
- la sede y la información CEPRE-UNU, académica, personal y de contacto;
- la información de pago y la tabla de pagos con el total;
- el parentesco, la observación y la declaración jurada;
- las líneas de firma del postulante y del apoderado.

En una inscripción por convenio, la información CEPRE-UNU muestra el N° de convenio y la información de pago dice `CONVENIO` y `PAGO A CARGO DE LA MUNICIPALIDAD (CONVENIO N° …)` en lugar de la tabla de pagos.

Se abre con `Ficha (PDF)` desde el menú de la fila o con `Ficha` desde el detalle. No se genera para inscripciones anuladas. Si la inscripción tiene carnet (ver 18.2), sale en la segunda hoja del mismo PDF, para imprimir ambos juntos. La tabla de pagos muestra solo los pagos de la inscripción; los de un cambio de carrera o de turno se ven en el detalle.

### 18.2. Carnet

Es un PDF con un carnet por hoja A4. El carnet mide 18,62 × 6,2 cm, frente y reverso juntos (cada mitad, 9,31 × 6,2 cm), la medida de la mica. Para que salga con esa medida, al imprimirlo se elige la escala `Tamaño real` o 100 %, no `Ajustar a la página`, y se recorta por el borde exterior verde. Lleva:

- en la mitad izquierda, el nombre del proceso en la cabecera (por ejemplo, `PROCESO 2027-III`), los datos del postulante (turno, modalidad, carrera, documento, apellidos y nombres), la foto y la sede (en un convenio, la municipalidad con la palabra `CONVENIO`);
- en la mitad derecha, la firma y el sello, el nombre y cargo del director, el código QR y la nota.

Se genera para las inscripciones `APTO` y para las `NO APTO` que ya pagaron la primera cuota, una por una (`Carnet (PDF)` en el menú de la fila o `Carnet` en el detalle) o en lote (`Carnets` en el listado). No se genera para las anuladas, las que están en revisión ni las que aún no registran su pago. Es el mismo carnet que servirá cuando el alumno sea `APTO`: el QR dice en cada momento si ya completó el pago.

### 18.3. Verificación del carnet

El QR del carnet abre una página pública que muestra la foto del estudiante, el nombre, el DNI parcialmente oculto, el proceso, la sede (o filial o convenio), la carrera, la `Modalidad de pago` (por ejemplo `CUOTA ÚNICA`, `PARENTESCO UNU` o `CONVENIO N° …`) y el `Monto pagado` (la suma de los pagos de la inscripción; en un convenio, `A cargo de la municipalidad`). Arriba, en un recuadro de color, dice:

- `CARNET VÁLIDO` (verde): la inscripción es `APTO`;
- `NO APTO · PAGO INCOMPLETO` (amarillo): el alumno pagó la primera cuota pero le falta completar el pago, y la página dice cuánto le falta. Al completarlo, el mismo carnet sale `CARNET VÁLIDO`;
- `CARNET NO VÁLIDO` (rojo): la inscripción está anulada o no tiene carnet, por ejemplo porque está en revisión.

Al final, en `Aula y turno`, muestra el aula del estudiante con su piso y local, y el turno con su horario, para que sepa a qué aula ir; si aún no tiene aula, dice `Aula por asignar`. La foto y el aula solo aparecen si la inscripción tiene carnet; en una inscripción sin carnet la página muestra el turno junto a los demás datos.

Referencias de imagen:
`[Figura GI-13: Ficha de matrícula]`
`[Figura GI-14: Carnet]`
`[Figura GI-15: Verificación del carnet por QR]`

## 19. Módulo Validar pagos

### 19.1. Objetivo

Asociar un pago libre a una inscripción que ya tiene saldo por pagar. Se usa para las cuotas siguientes o cuando `Asociar pendientes` omitió un pago.

### 19.2. Procedimiento

La pantalla tiene dos partes: a la izquierda `1 Obligación de pago` y a la derecha `2 Pago del banco`.

1. ingresar a `Inscripciones > Validar pagos` (o usar `Validar pago` en el menú de la inscripción, que ya la trae buscada);
2. en `Obligación de pago`, buscar por código de inscripción, DNI o apellidos y seleccionar la obligación; cada una muestra el total, lo pagado y el saldo;
3. en `Pago del banco`, registrar el DNI, el N° de operación y la fecha de pago, y seleccionar `Buscar pago`. El sistema valida los datos: el DNI debe tener entre 8 y 12 dígitos, el número de operación solo dígitos y la fecha no puede ser posterior a hoy; si algo falta, el campo se marca en rojo;
4. elegir el pago correcto en la lista (los que ya se usaron aparecen como `Ya usado` y no se pueden elegir);
5. seleccionar `Validar y asociar pago`.

Para cambiar de inscripción basta con elegir otra obligación en la lista de la izquierda. `Pagos ya asociados` muestra los pagos que ya tiene la obligación.

### 19.3. Resultado esperado

El pago pasa a `REGISTRADO` y la obligación recalcula su saldo, pasando a `PARCIAL` o `PAGADO` según corresponda. Si la inscripción era `NO APTO` y con este pago completa el total, queda `APTO`, y el QR de su carnet ya impreso pasa a decir `CARNET VÁLIDO`, sin reimprimirlo.

Referencia de imagen:
`[Figura GI-16: Validación de pagos]`

## 20. Módulo Reportes

### 20.1. Objetivo

Analizar las inscripciones del proceso con indicadores y gráficos, y exportarlas.

### 20.2. Procedimiento

1. ingresar a `Inscripciones > Reporte de inscripciones`;
2. elegir el proceso (o `Todos los procesos`) y, si corresponde, la modalidad, la sede, el turno y el estado;
3. revisar los indicadores: `Inscritos` (y cuántos desde el portal), `Aptos`, `No aptos` (con saldo y pago parcial) y `Recaudado` frente a lo esperado;
4. revisar los gráficos:
   - `Inscripciones por día`, hasta los últimos 31 días con inscripciones;
   - `Estado de las inscripciones`;
   - `Estado del pago`, `Sexo` y `Origen` (personal o portal en línea);
   - `Por carrera`, `Por modalidad`, `Por turno` y `Por sede`, con barras divididas en aptos, no aptos y anulados;
5. al pasar el mouse sobre un gráfico se ve su detalle; el botón `Tabla` de cada gráfico muestra las cifras exactas;
6. seleccionar `Exportar Excel` para descargar el listado con los mismos filtros;
7. seleccionar `Lista de estudiantes` para descargar, con los mismos filtros, una lista para imprimir: una hoja por sede, filial o convenio, ordenada por apellidos, con N°, N° de registro, DNI, apellidos y nombres, carrera, turno, aula y estado. Con un convenio y el estado `APTO` sale la lista oficial que se entrega a la municipalidad;
8. verificar el archivo generado.

La exportación con el formato CEPRE incluye los códigos de Admisión cuando están registrados (ver 13.6). Sus dos primeras columnas son `NRO_REG` (el código de inscripción, el mismo `N° REG.` de la exportación de pagos) y `FECHA_Y_HORA`, y las filas salen en orden de registro. Ya no hace falta pegarla en el Drive: las hojas `DATA CEPRE-UNU` y `PAGOS` las actualiza el botón `Drive` del listado de inscripciones, y el sistema lo hace solo cada 10 minutos. Al final agrega las columnas `AULA`, `TURNO` y `ESTADO` (`APTO`, `NO APTO` o `ANULADO`); con el filtro de estado se obtiene, por ejemplo, la lista de solo aptos o solo no aptos.

### 20.3. Resultado esperado

El sistema produce un reporte ordenado para control administrativo y para entregar a Admisión.

Referencia de imagen:
`[Figura GI-17: Reporte de inscripciones]`

## 21. Portal del postulante

El portal es la parte pública del sistema; el postulante no necesita usuario. Se ingresa en la dirección del sistema seguida de `/postulante`. El personal debe conocerlo para orientar a los postulantes: lo abre con el botón `Portal del postulante` de la barra superior, que se abre en otra pestaña; al pasar el mouse muestra la dirección para escribirla en las máquinas de inscripción de la oficina.

### 21.1. Inscripción en línea

1. el postulante entra a `/postulante` y elige inscribirse. Si el proceso tiene exoneraciones (Parentesco UNU), la portada muestra el aviso `¿Es exonerado por PARENTESCO UNU?`, que le indica elegir `Sin costo` y subir su constancia escaneada, y advierte que, si no se verifica, la inscripción será anulada;
2. ingresa su DNI y el N° de operación de su pago y selecciona `Verificar pago`:
   - si no hay un pago libre con esos datos, ve un aviso que le pide revisar el voucher; si pagó hoy, el pago puede tardar en aparecer;
   - si lo hay, ve sus pagos libres; marca los que usa y elige la modalidad de pago;
   - si es una beca, escribe el N° de resolución y sube la resolución escaneada en `Resolución escaneada` (PDF, JPG o PNG de hasta 5 MB); el campo le pide mostrar el original al personal administrativo, que lo verifica al revisar la inscripción (ver 16.8);
3. si es exonerado, en el paso 1 elige `Sin costo` en lugar de verificar un pago: escribe su DNI y el `N° DE CONSTANCIA`, sube la constancia escaneada en `Constancia escaneada` (PDF o foto, hasta 5 MB) y ve la alerta `Su inscripción quedará en revisión`: el personal verificará su constancia original y, si no se verifica, la inscripción será anulada. No se traen datos registrados ni de RENIEC (escribe sus datos) y, si su DNI ya está registrado en el CEPRE-UNU, el sistema le pide acercarse al personal administrativo;
4. el panel `Tenga a la mano` le recuerda lo que necesita: documento, número de operación (y, si es exonerado, el N° de constancia y la constancia escaneada), colegio y año de egreso, y la sede, carrera y turno;
5. completa los mismos datos de los pasos 2 a 4 del asistente; el número de documento es el validado en el paso 1 y no se puede cambiar, y con 8 dígitos el tipo DNI se elige solo (si es otro documento, lo cambia);
6. al terminar recibe su código de inscripción y puede usar `Descargar ficha`. La pantalla final muestra la alerta `Su inscripción está en revisión`: si no se verifica, será anulada (si es exonerado o becado, le pide mostrar su constancia o resolución original al personal administrativo).

Diferencias con el asistente del personal:

- solo se usan pagos y datos del DNI ingresado;
- no se permite una segunda inscripción en el mismo proceso;
- no se sube foto: se toma en el CEPRE-UNU;
- la inscripción queda **EN REVISIÓN** hasta que un gestor la verifica y la aprueba (ver 16.8); si no se verifica, se anula;
- hay un límite de intentos por minuto para evitar abusos;
- si la resolución o constancia aún no está emitida, el responsable de la matrícula puede dar el código de autorización del proceso (ver 16.3.5) y la inscripción continúa en revisión.

### 21.2. Consultar la inscripción

1. el postulante entra a `/postulante` y elige consultar;
2. ingresa su DNI y el N° de operación de cualquiera de sus pagos;
3. el sistema muestra el estado de la inscripción y su aula;
4. puede usar `Descargar ficha` y, si la inscripción tiene carnet (`APTO`, o `NO APTO` con la primera cuota pagada), `Descargar carnet` (la ficha también trae el carnet en la segunda hoja); si su aula es virtual, ve `Entrar a la clase virtual`.

Si el postulante pagó pero no terminó de inscribirse, la consulta muestra el aviso `Aún no completa su inscripción` con el botón `Inscribirme`, que lo lleva a la inscripción en línea. Si no hay pago ni inscripción con esos datos, indica que no se encontró la inscripción.

Los enlaces de descarga vencen a los 60 minutos; si vencen, basta con volver a consultar.

Referencias de imagen:
`[Figura PP-01: Portal del postulante]`
`[Figura PP-02: Inscripción en línea]`
`[Figura PP-03: Consulta de la inscripción]`

## 22. Caso de uso integral del sistema

Para una operación ordenada, se recomienda seguir este flujo:

1. el `SuperAdministrador` crea o verifica usuarios y roles;
2. el `SuperAdministrador` verifica los catálogos base (sección 12);
3. el `SuperAdministrador` crea el proceso con sus fechas y el año desde el que es Extraordinario;
4. el `SuperAdministrador` configura la oferta del proceso, las aulas, las reglas de pago y el carnet;
5. el `Gestor de Inscripciones CEPRE` carga el TXT del banco del día y registra los pagos manuales;
6. el `Gestor de Inscripciones CEPRE` inscribe a los postulantes que acuden al CEPRE-UNU y aprueba las inscripciones del portal;
7. el `Gestor de Inscripciones CEPRE` sube las fotos y entrega la ficha y el carnet;
8. las cuotas siguientes se validan desde `Pagos` o `Validar pagos`;
9. se generan reportes para seguimiento;
10. al final, el `SuperAdministrador` registra los códigos de Admisión y se exporta el listado para Admisión.

## 23. Buenas prácticas operativas

1. cargar el TXT del banco antes de empezar a inscribir cada día;
2. validar siempre el documento del postulante antes de guardar;
3. revisar cuidadosamente correo, celular y datos del apoderado;
4. verificar que el año de egreso sea correcto, porque de él depende la modalidad;
5. revisar diariamente las inscripciones `En revisión` del portal;
6. usar el rol operativo para el trabajo diario y reservar el rol administrador para la configuración;
7. registrar observaciones cuando exista alguna inconsistencia;
8. generar reportes periódicamente para control interno.

## 24. Errores operativos frecuentes

1. inscribir antes de cargar el TXT del banco del día;
2. registrar un pago manual con un DNI equivocado;
3. registrar mal el año de egreso, lo que asigna otra modalidad;
4. no actualizar el año desde el que es Extraordinario al pasar de un proceso a otro;
5. no habilitar en la oferta del proceso una modalidad para egresados o para estudiantes en colegio;
6. dejar un turno sin aulas con capacidad en el proceso;
7. olvidar aprobar las inscripciones del portal;
8. entregar carnets sin haber configurado la firma y el director;
9. asignar permisos excesivos a usuarios operativos;
10. confundir la lengua materna: quien habla castellano desde niño marca `CASTELLANO`, no `NATIVA`;
11. ignorar los pendientes de `Para atender` en el inicio, sobre todo las inscripciones aptas sin aula.

## 25. Datos demo cargados para el manual

Para elaborar capturas y demostraciones, los datos de prueba incluyen:

- el proceso `2026-I`;
- `50` inscripciones `APTO` en la modalidad `ORDINARIO` y el turno `MAÑANA`;
- personas con ubigeo de `UCAYALI / CORONEL PORTILLO`;
- pagos registrados y aulas asignadas;
- el usuario `gestor.cepre` con el rol `GESTOR DE INSCRIPCIONES CEPRE` (inscripciones, pagos y reportes; los permisos de fotos se asignan aparte).

## 26. Procedimiento para recargar datos de demostración

Si se requiere volver a cargar la información demo, puede utilizarse el siguiente comando. **No usar en producción.**

```bash
php artisan db:seed --class=DevelopmentDataSeeder --no-interaction
```

## 27. Conclusiones

El sistema CEPRE UNU administra de manera integral el proceso de inscripción: seguridad, configuración de cada proceso, pagos, inscripción presencial y en línea, fotos, ficha de matrícula, carnet con verificación y reportes.

La correcta utilización del sistema depende de dos factores principales:

1. una configuración adecuada de cada proceso por parte del `SuperAdministrador`;
2. una operación ordenada y precisa por parte del `Gestor de Inscripciones CEPRE`.

La presente guía puede ser utilizada como base para capacitación interna, control operativo y documentación institucional definitiva.

## 28. Anexos sugeridos

Para una versión formal de entrega, se recomienda añadir los siguientes anexos:

1. capturas del inicio de sesión;
2. capturas del panel principal;
3. capturas de cada módulo;
4. capturas del asistente de inscripción completo;
5. ejemplo de ficha de matrícula y de carnet;
6. capturas del portal del postulante;
7. ejemplo de reporte exportado;
8. glosario breve de términos del sistema.
