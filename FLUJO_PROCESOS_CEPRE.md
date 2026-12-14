# UNIVERSIDAD NACIONAL DE UCAYALI
## CENTRO PREUNIVERSITARIO - CEPRE UNU
### FLUJO DE PROCESOS DEL SISTEMA DE INSCRIPCIONES

Este documento resume con diagramas **qué se hace y en qué orden** para que el sistema funcione de punta a punta. Empieza en la puesta en marcha y termina cuando el postulante tiene su ficha y su carnet y aparece en los reportes.

> **Actualizado en diciembre de 2026:** la inscripción se muestra como **APTO** (internamente ACTIVO) y **NO APTO** (internamente PENDIENTE), y es APTO solo con el pago completo (con la primera cuota queda NO APTO, pero ya tiene carnet y su QR dice que le falta pagar); código de autorización del proceso para un documento aún no emitido; cambio de carrera y de turno cobrados por separado con su regla de pago; aulas virtuales con enlace; lista de estudiantes por aula; ficha con el carnet en la segunda hoja.

> **Actualizado en noviembre de 2026** para la nueva interfaz (Inertia + React): nombres de botones y menús, avisos del paso de pago, DNI automático, lengua materna CASTELLANO, aviso de pago sin inscripción en la consulta del portal, y el seguimiento con gráficos en el inicio y en el reporte.

Complementa a:

- `MANUAL_INSTALACION_CEPRE.md`: detalle técnico de instalación y actualización.
- `MANUAL_USUARIO_CEPRE.md`: detalle pantalla por pantalla.

> Los diagramas usan Mermaid. Se ven renderizados en GitHub, GitLab, VS Code (con vista previa Markdown) y la mayoría de editores modernos.

---

## Índice

1. Mapa general
2. Puesta en marcha técnica
3. Configuración: orden obligatorio
4. Checklist antes de abrir inscripciones
5. Pagos: primero el pago
6. Flujo de una inscripción (asistente de 4 pasos)
7. Inscripción en línea desde el portal del postulante
8. Fotos, ficha de matrícula y carnet
9. Seguimiento: inicio y reporte de inscripciones
10. Estados del sistema
11. Reglas automáticas que conviene conocer
12. Observaciones pendientes

---

## 1. Mapa general

```mermaid
flowchart LR
    A["1. Puesta en marcha<br/>técnica"] --> B["2. Seguridad<br/>usuarios, roles, permisos"]
    B --> C["3. Mantenedores<br/>catálogos base"]
    C --> D["4. Configuración académica<br/>del proceso"]
    D --> E["5. Inscripción<br/>asistente de 4 pasos"]
    F["Pagos<br/>TXT del banco o manual"] --> E
    P["Portal del postulante<br/>inscripción en línea"] --> R["Revisión<br/>del personal"]
    F --> P
    R --> H
    E --> H["Inscripción APTO"]
    H --> K["Fotos, ficha<br/>y carnet con QR"]
    H --> I["Reportes<br/>y exportación Excel"]
```

| Etapa | Responsable | Frecuencia |
|---|---|---|
| Puesta en marcha técnica | Soporte TI | Una vez por servidor |
| Seguridad | SuperAdministrador | Al inicio y cuando ingresa personal |
| Mantenedores | SuperAdministrador | Al inicio; se actualiza ocasionalmente |
| Configuración académica | SuperAdministrador | **Cada nuevo proceso** |
| Pagos (TXT del banco y pagos manuales) | Gestor de Inscripciones | Diario durante el proceso |
| Inscripciones y revisión de las del portal | Gestor de Inscripciones | Diario durante el proceso |
| Fotos, ficha y carnet | Gestor de Inscripciones | Durante el proceso |
| Reportes y códigos de Admisión | Ambos perfiles | A demanda y al final del proceso |

---

## 2. Puesta en marcha técnica

```mermaid
flowchart TD
    A[Clonar repositorio] --> B{"¿Windows en<br/>red local?"}
    B -- Sí --> W1["instalar-entorno.bat<br/>(base limpia con catálogos)"]
    W1 --> W2["iniciar-red-local.bat"]
    B -- No --> C["composer install<br/>npm ci"]
    C --> D["Copiar .env.example a .env<br/>APP_URL y DB_*"]
    D --> E[php artisan key:generate]
    E --> F["php artisan migrate --seed"]
    F --> G[php artisan storage:link]
    G --> H[npm run build]
    W2 --> L["Ingresar con superadmin"]
    H --> L
```

Puntos clave:

- Requiere **PHP 8.4 o superior** con las extensiones `gd`, `zip`, `mbstring`, `dom`, `fileinfo` y `pdo_mysql`, y **Node.js 20.19+ o 22.12+** (lo pide Vite 8). Los scripts de Windows verifican ambas versiones.
- `npm run build` también usa PHP: genera las rutas del frontend con Wayfinder antes de compilar, por eso PHP debe estar en el PATH.
- `db:seed` carga los catálogos base (ubigeo, países, colegios, tipos de documento, carreras, sedes, modalidades, turnos, conceptos de pago), los permisos, el rol `ADMINISTRADOR` y el usuario `superadmin`.
- El rol `ADMINISTRADOR` tiene acceso total; los demás roles necesitan que se les asignen los permisos.
- Para **actualizar** una instalación con datos no se usa `instalar-entorno` (borra la base): en Windows se baja el código con `git pull origin main` y se ejecuta `actualizar-sistema.bat`; en el servidor de producción (DOM Cloud) el despliegue se hace solo al subir a `main`, con `migrate`, `npm ci`, `npm run build` y la limpieza de cachés (ver el manual de instalación).

---

## 3. Configuración: orden obligatorio

Cada pantalla depende de datos creados en pantallas anteriores. Si se salta un paso, el siguiente no tendrá opciones para seleccionar.

```mermaid
flowchart TD
    subgraph SEG["Seguridad"]
        S1[Permisos] --> S2[Roles] --> S3[Usuarios]
    end

    subgraph MAN["Mantenedores: catálogos base"]
        M1[Sedes]
        M2[Carreras]
        M3["Modalidades CEPRE<br/>condición: egresado o en colegio"]
        M4["Turnos<br/>con horario"]
        M5["Aulas<br/>físicas o virtuales con enlace"]
        M6["Conceptos de pago<br/>con su uso"]
        M7[Colegios]
    end

    subgraph CFG["Configuración académica: por cada proceso"]
        C1["Proceso<br/>fechas, año desde el que es<br/>EXTRAORDINARIO y código de autorización"] --> C2["Oferta del proceso<br/>modalidades y carreras<br/>por sede y modalidad"]
        C1 --> C3["Aulas del proceso<br/>turno + aula + capacidad"]
        C1 --> C4["Reglas de pago<br/>monto, cuotas y documento requerido;<br/>también cambio de carrera y de turno"]
        C1 --> C5["Carnet<br/>director, cargo, firma y nota"]
        C1 -.al final.-> C6["Códigos de Admisión<br/>opcional"]
    end

    SEG --> MAN
    M1 --> C2
    M2 --> C2
    M3 --> C2
    M4 --> C3
    M5 --> C3
    M6 --> C4
    M3 -.opcional.-> C4
```

### 3.1. Paso a paso de configuración de un nuevo proceso

| # | Menú | Qué registrar | Depende de |
|---|---|---|---|
| 1 | Configuración académica › Procesos | Nombre con el periodo en romanos (por ejemplo `2027-I`), fecha y hora de inicio y fin, el **año desde el que es EXTRAORDINARIO** y, si se usa, el **código de autorización** (lo conoce solo el responsable de la matrícula; se guarda cifrado) | — |
| 2 | Configuración académica › Oferta del proceso | Modalidades CEPRE habilitadas y carreras habilitadas en cada sede para cada modalidad | Proceso, Sedes, Carreras, Modalidades |
| 3 | Configuración académica › Aulas por proceso › Asignar aulas | Turno, aula y capacidad | Proceso, Turnos, Aulas |
| 4 | Configuración académica › Reglas de pago | Concepto, monto total, cuotas y monto mínimo de la primera, documento requerido (por ejemplo, N° de resolución de beca), vigencia y, si aplica, modalidad. Además, una regla para `CAMBIO DE CARRERA` y otra para `CAMBIO DE TURNO`, con su monto y las fechas en que se permite cada cambio | Proceso, Conceptos de pago |
| 5 | Configuración académica › Carnet | Nombre y cargo del director, imagen de firma y sello, nota del carnet | — |
| 6 | Configuración académica › Códigos de Admisión *(al final, opcional)* | Códigos que entrega Admisión por sede, modalidad y carrera; se registran a mano o con la plantilla Excel (`Descargar plantilla` / `Cargar plantilla`) | Proceso con oferta |

Ejemplos de reglas de pago, como en el sistema anterior:

| Modalidad de pago | Monto mínimo para inscribir | Documento requerido |
|---|---|---|
| Cuota única | S/ 500 | — |
| Fraccionado en 2 cuotas | S/ 275 (suma de pagos del DNI) | — |
| Parentesco UNU | S/ 0 (sin pago, queda EXONERADO) | N° de constancia de RRHH y constancia escaneada |
| Beca académica | S/ 50 (libros) | N° de resolución y resolución escaneada |
| Media beca | S/ 250 | N° de resolución y resolución escaneada |

Una regla de S/ 0 de inscripción debe pedir un documento: toda exoneración necesita su sustento. Las reglas de un cambio (carrera o turno) no piden documento y no aparecen en el paso 1.

> **Importante:** cada turno en el que se inscribe necesita al menos un aula habilitada con capacidad (paso 3). El asistente solo ofrece los turnos que tienen aulas.

---

## 4. Checklist antes de abrir inscripciones

- [ ] Hay un **proceso HABILITADO** cuya fecha de inicio ya pasó y cuya fecha de fin no ha llegado.
- [ ] El proceso tiene correcto el **año desde el que es EXTRAORDINARIO** (por ejemplo, en el proceso 2027-I: desde 2026 es EXTRAORDINARIO O RESERVA y hasta 2025, ORDINARIO).
- [ ] La **oferta del proceso** tiene habilitadas una modalidad para egresados y otra para quienes están en el colegio, y las carreras de cada sede.
- [ ] Cada turno tiene **aulas habilitadas con capacidad** suficiente.
- [ ] Hay **reglas de pago habilitadas y vigentes hoy** para el proceso.
- [ ] Si se permiten cambios de carrera o de turno, sus **reglas de cambio** tienen las fechas correctas.
- [ ] Si se aceptarán becas o exoneraciones con el documento aún en trámite, el proceso tiene **código de autorización**.
- [ ] El **carnet** tiene configurados el director, el cargo y la firma.
- [ ] El personal operativo tiene un rol con los permisos de inscripciones, pagos y fotos.
- [ ] Se cuenta con el **TXT del banco** del día para cargar los pagos.

---

## 5. Pagos: primero el pago

Nadie se inscribe sin un pago previo, salvo los exonerados con documento (Parentesco UNU, ver 6.1). Cada pago queda **LIBRE** hasta que se usa en una inscripción; entonces pasa a **REGISTRADO** y ya no se puede volver a usar.

```mermaid
flowchart LR
    A["TXT del banco<br/>Pagos › Importaciones TXT"] --> L["Pago LIBRE"]
    B["Pago manual<br/>Admisión, Posgrado,<br/>otra cuenta UNU"] --> L
    L --> I["Paso 1 del asistente<br/>o portal del postulante"]
    I --> R["Pago REGISTRADO<br/>en la inscripción"]
    L --> V["Validar pagos<br/>cuotas siguientes"]
    V --> R
```

- **TXT del banco:** en `Inscripciones › Pagos`, botón **Importaciones TXT** y luego **Importar TXT** (recaudación BBVA). El sistema muestra la **Revisión del TXT bancario** (cabecera, totales, duplicados y observaciones) y, si todo cuadra, se usa **Confirmar importación**. Se crea un pago LIBRE por cada depósito.
- **Pago manual:** en `Inscripciones › Pagos`, botón **Registrar pago**, con la ubicación (ADMISIÓN, POSGRADO u OTRA CUENTA UNU), el DNI, el N° de operación y el monto, que debe ser mayor a 0. Parentesco UNU ya no se registra como pago de S/ 0.
- **Cuotas siguientes:** en la lista de importaciones, la acción **Asociar pendientes** asocia automáticamente los pagos de quienes ya tienen saldo. También se puede hacer uno por uno en `Inscripciones › Validar pagos` (buscando el pago por DNI, operación y fecha, que el sistema valida antes de buscar).

Validaciones:

- El DNI del pago debe ser el del postulante.
- Se aceptan varios pagos del mismo DNI; se suman para llegar al mínimo de la regla.
- Se acepta pagar de más (por ejemplo, S/ 501 sobre S/ 500), pero no seguir pagando una obligación ya cubierta.
- Si la regla pide un documento (resolución o constancia), es obligatorio ingresar su N° y, en el asistente del personal, subirlo escaneado (PDF, JPG o PNG de hasta 5 MB).

---

## 6. Flujo de una inscripción (asistente de 4 pasos)

Ruta: **Inscripciones › Nueva inscripción**.

```mermaid
flowchart TD
    START([Nueva inscripción]) --> P0{"¿Hay proceso activo<br/>con oferta y reglas de pago?"}
    P0 -- No --> X0["Bloqueado con el motivo"]
    P0 -- Sí --> P1

    P1["Paso 1 · Validación de pago<br/>DNI + N° de operación"] --> V0{"¿Existe un pago LIBRE<br/>con esos datos?"}
    V0 -- No --> X0b["Aviso: No encontramos un pago<br/>libre con esos datos"]
    V0 -- Sí --> L1["Lista todos los pagos LIBRES del DNI<br/>marcar los que se usan y elegir la regla"]
    L1 --> V1{"¿La suma alcanza<br/>el mínimo de la regla?"}
    V1 -- No --> X1["No continúa: falta monto<br/>o registrar otro pago"]
    V1 -- Sí --> P2

    P2["Paso 2 · Información personal<br/>DNI elegido solo si tiene 8 dígitos<br/>se autocompleta si el DNI ya existe<br/>o con RENIEC; contacto y apoderado"] --> P3
    P3["Paso 3 · Información general<br/>colegio y año de egreso"] --> M3["Modalidad automática<br/>según el año de egreso"]
    M3 --> P4

    P4["Paso 4 · Postulación<br/>sede, carrera y turno<br/>revisión del resumen y foto"] --> V4{"¿Aula con cupo<br/>en ese turno?"}
    V4 -- No --> X4[Error: sin aulas disponibles]
    V4 -- Sí --> S4["Se registra la inscripción<br/>código correlativo + aula automática<br/>pagos pasan a REGISTRADO"]
    S4 --> OK(["APTO con el pago completo<br/>NO APTO si falta una cuota"])
```

Notas:

- **Pago no encontrado:** si no hay un pago LIBRE con ese DNI y número de operación, el asistente muestra un aviso con qué revisar (TXT cargado, pago manual registrado, pago no usado antes). Si lo hay, lista **todos** los pagos libres del DNI, con el buscado ya marcado.
- **Tipo de documento:** al validar el pago, si el número tiene 8 dígitos se elige **DNI** automáticamente; con otra longitud el usuario elige el tipo (por ejemplo, carné de extranjería).
- **Identidad étnica:** es opcional.
- **Lengua materna:** `CASTELLANO`, `NATIVA` (pide la lengua nativa) o `EXTRANJERA` (pide la lengua extranjera). Un postulante mestizo que habla castellano marca `MESTIZO` y `CASTELLANO`.
- **Validación:** todos los datos los valida el servidor; los campos con error se marcan en rojo con su mensaje.
- **Modalidad automática:** si el año de egreso es menor o igual al máximo del proceso, el postulante es egresado (ORDINARIO); si es mayor, está en el colegio (EXTRAORDINARIO O RESERVA). Se toma la modalidad CEPRE habilitada en el proceso para esa condición.
- **Activación:** la inscripción queda **APTO** cuando lo pagado cubre el total de la regla. Con la primera cuota se inscribe, pero queda **NO APTO** hasta completar el pago; al registrar el pago que lo completa (**Validar pago**), pasa sola a APTO. Las modalidades sin costo, como Parentesco UNU, quedan APTO al registrarse.
- **Duplicados:** si el postulante ya tiene una inscripción en el mismo proceso, el sistema avisa y el personal decide si continuar.
- **Aula:** se asigna sola, recorriendo las aulas del turno por lugar, piso y nombre, y tomando la primera con cupo. Puede cambiarse desde el menú de la fila en el listado (**Asignar aula**).

### 6.1. Exonerados con documento (Parentesco UNU)

Los hijos de trabajadores de la UNU presentan la **constancia de parentesco** de RRHH y no pagan. No se registra un pago: en el paso 1 se elige **Sin costo**.

```mermaid
flowchart LR
    A["Constancia de parentesco<br/>original (RRHH)"] --> B["Personal revisa: el hijo<br/>de la constancia es el postulante"]
    B --> C["Paso 1 · Sin costo<br/>DNI + N° de constancia<br/>+ constancia escaneada"]
    C --> D{"¿N° usado por<br/>otro postulante?"}
    D -- Sí --> X["Rechazado"]
    D -- No --> E["Pasos 2 a 4"]
    E --> F(["Inscripción APTO<br/>pago EXONERADO S/ 0<br/>constancia guardada"])
```

- En el **portal** el postulante también elige **Sin costo**: DNI, N° de constancia y la constancia escaneada (PDF o foto). La inscripción queda **EN REVISIÓN** y una alerta le advierte que el personal verificará su constancia original y que, si no se verifica, será anulada. El administrativo compara el original con el escaneado del detalle y aprueba (sin documento no se puede aprobar), o la anula.
- En el portal, sin un pago que respalde el DNI, la inscripción sin costo no trae datos registrados ni de RENIEC (el postulante escribe sus datos) y, si el DNI ya está registrado en el CEPRE-UNU, se le pide acercarse al personal administrativo. Así nadie ve ni cambia los datos de otra persona escribiendo su DNI.
- La constancia se guarda en `storage/app/private/beneficios/{proceso}` y se ve en el detalle de la inscripción (**Ver constancia**). Desde ahí también se sube o reemplaza.
- Las becas siguen con pago (S/ 50 o S/ 250), pero también suben su resolución escaneada, en el asistente del personal o en el portal. Sin el documento no se puede **Aprobar revisión**.
- Los documentos subidos en asistentes que no se terminaron se borran solos al día siguiente.

### 6.2. Documento aún no emitido: código de autorización

```mermaid
flowchart LR
    A["Beca o exoneración<br/>sin resolución o constancia emitida"] --> B["Paso 1 · marcar<br/>La … aún no está emitida"]
    B --> C{"¿Código de autorización<br/>del proceso correcto?"}
    C -- No --> X["No continúa<br/>(intentos limitados)"]
    C -- Sí --> D["Pasos 2 a 4<br/>sin N° ni documento"]
    D --> E(["Inscripción EN REVISIÓN"])
    E --> F["Cuando se emite: registrar el N° y subir<br/>el escaneado en el detalle"]
    F --> G["Aprobar revisión"]
```

- Solo aparece si la regla pide documento y el proceso tiene código. Funciona en el asistente del personal y en el portal (el responsable da el código bajo su supervisión).
- El código no se muestra ni se guarda en la inscripción; en la base está cifrado.
- Sin el documento escaneado no se puede **Aprobar revisión**.

---

## 7. Inscripción en línea desde el portal del postulante

El postulante entra sin usuario a `/postulante`. Desde ahí puede inscribirse o consultar su inscripción.

```mermaid
sequenceDiagram
    autonumber
    actor P as Postulante
    participant W as Portal /postulante
    participant S as Sistema
    actor G as Gestor

    P->>W: DNI + N° de operación del voucher
    W->>S: Busca pagos LIBRES de ese DNI
    alt No hay pago libre con esos datos
        S-->>W: Aviso: revisar el voucher o volver más tarde
    else Hay pagos libres
        S-->>W: Pagos encontrados (DNI elegido solo si tiene 8 dígitos)
    end
    P->>W: Completa los pasos 2 a 4 (sin subir foto)
    W->>S: Registra la inscripción EN REVISIÓN
    S-->>P: Código de inscripción
    G->>S: Inscripciones › Ver solo en revisión › Aprobar revisión
    S->>S: Si el pago cubre el total: APTO
    P->>W: Consulta con DNI + N° de operación
    alt Pagó pero no terminó de inscribirse
        W-->>P: Aviso "Aún no completa su inscripción" + botón Inscribirme
    else Tiene inscripción
        W-->>P: Estado, aula (y enlace si es APTO y virtual) y ficha; carnet si es APTO o pagó la 1.ª cuota
    end
```

Diferencias con el asistente del personal:

- El número de documento queda fijo (es el del pago): solo se usan pagos y datos de ese DNI. El tipo de documento se elige solo si tiene 8 dígitos y se puede cambiar.
- No se permite una segunda inscripción en el mismo proceso.
- No se sube foto; se toma en el CEPRE-UNU.
- La inscripción queda **EN REVISIÓN** hasta que un gestor con el permiso de cambiar el estado la apruebe o la anule.
- Las descargas de la ficha y el carnet usan enlaces firmados que vencen en 60 minutos.
- Hay un límite de intentos por minuto para evitar abusos.

---

## 8. Fotos, ficha de matrícula y carnet

```mermaid
flowchart LR
    F["Inscripciones › Fotos<br/>subida en lote, nombre = DNI"] --> A["Foto del postulante"]
    U["Paso 4 del asistente<br/>Subir foto / Cambiar foto"] --> A
    A --> FI["Ficha de matrícula PDF"]
    A --> CA["Carnet PDF con QR"]
    CA --> Q["/verificar/código<br/>VÁLIDO, PAGO INCOMPLETO<br/>o NO VÁLIDO"]
```

- **Fotos:** se guardan por DNI (sirven para todos los procesos), recortadas a 300 × 400 px. Se suben en lote con **Subir fotos** y se exportan con **Descargar ZIP** por proceso para la imprenta. La foto también aparece en el listado de inscripciones y en las últimas inscripciones del inicio; sin foto se muestran las iniciales.
- **Ficha de matrícula:** datos del postulante, del colegio, de la postulación y la tabla de pagos de la inscripción, con espacio para firmas. Si la inscripción tiene carnet, sale en la segunda hoja. Se abre desde el menú de la fila (**Ficha (PDF)**) o desde el detalle (**Ficha**).
- **Carnet:** para las inscripciones APTO y las NO APTO que ya pagaron la primera cuota (no para las anuladas, en revisión o sin pago); mide 18,62 × 6,2 cm, la medida de la mica, y se imprime en tamaño real; muestra el nombre del proceso (por ejemplo, `PROCESO 2027-III`). Se genera uno por uno (**Carnet (PDF)** o **Carnet** en el detalle) o en lote con los filtros del listado (**Carnets**).
- **Verificación:** el QR del carnet lleva a una página pública que muestra el nombre, el DNI enmascarado y si la inscripción es **VÁLIDA** (APTO), **NO APTO · PAGO INCOMPLETO** (pagó la primera cuota; dice cuánto le falta) o **NO VÁLIDA** (anulada, o sin carnet). Si la inscripción tiene carnet, muestra también la foto y, al final, el aula con su turno.
- **Lista de estudiantes por aula:** en **Mantenedores › Turnos** (todas las aulas del turno, una hoja por aula) o en **Aulas por proceso** (una sola aula). Es un PDF generado al momento, con código, apellidos y nombres, DNI, carrera, estado y firma.

---

## 9. Seguimiento: inicio y reporte de inscripciones

```mermaid
flowchart LR
    I[("Inscripciones<br/>y pagos")] --> IN["Inicio<br/>proceso vigente"]
    I --> RE["Reporte de inscripciones<br/>con filtros"]
    IN --> PA["Para atender<br/>enlaces a cada pendiente"]
    RE --> EX["Exportar Excel<br/>formato CEPRE"]
```

- **Inicio:** muestra el proceso vigente con el avance del periodo y los días que faltan, los inscritos, las inscripciones y pagos validados de hoy, los aptos, las que están en revisión, las que tienen saldo y lo **recaudado** frente a lo esperado. Tiene gráficos de inscripciones por día (últimos 14 días), estado de las inscripciones, carreras con más inscritos, estado del pago, turno y sede, la **ocupación de aulas** por turno y la lista **Para atender** (inscripciones en línea por aprobar, pagos por regularizar, inscripciones aptas sin aula y pagos del banco sin usar), cada una con su enlace.
- **Reporte de inscripciones:** con los mismos filtros que el Excel (proceso, modalidad, sede, turno y estado) muestra indicadores, recaudación y gráficos por día, estado, pago, sexo, origen (personal o portal), carrera, modalidad, turno y sede. Cada gráfico tiene la vista **Tabla** con las cifras exactas. El Excel agrega al final el aula, el turno y el estado (APTO, NO APTO o ANULADO).

---

## 10. Estados del sistema

### 10.1. Inscripción

```mermaid
stateDiagram-v2
    [*] --> NO_APTO: Postulación guardada
    NO_APTO --> APTO: Lo pagado cubre el total
    NO_APTO --> ANULADO: Anulada con motivo
    NO_APTO --> EN_REVISION: Registrada desde el portal o con documento en trámite
    EN_REVISION --> APTO: Aprobada por un gestor
    EN_REVISION --> ANULADO: Anulada con motivo
    APTO --> ANULADO: Anulada con motivo (mín. 10 caracteres), libera el aula
    ANULADO --> [*]
```

> En pantalla y en los reportes se muestran **APTO** y **NO APTO**; internamente siguen siendo ACTIVO y PENDIENTE. "EN REVISIÓN" no es un estado aparte: es una inscripción marcada para revisión. En el listado aparece con su propia etiqueta y el aviso **En revisión (N)** con el botón **Ver solo en revisión**.

### 10.2. Pago (detalle del banco o manual)

```mermaid
stateDiagram-v2
    [*] --> LIBRE: Importado del TXT o registrado a mano
    LIBRE --> REGISTRADO: Usado en una inscripción o cuota
```

### 10.3. Obligación de pago

```mermaid
stateDiagram-v2
    [*] --> PENDIENTE: Se registra la inscripción
    PENDIENTE --> PARCIAL: Pago menor al total
    PENDIENTE --> PAGADO: Pago total
    PARCIAL --> PAGADO: Saldo cubierto
```

### 10.4. Proceso

```mermaid
stateDiagram-v2
    [*] --> HABILITADO: Se crea
    HABILITADO --> DESHABILITADO: Manual
    DESHABILITADO --> HABILITADO: Manual
    HABILITADO --> CERRADO: Automático al pasar la fecha de fin
    DESHABILITADO --> CERRADO: Automático al pasar la fecha de fin
```

### 10.5. Resumen de estados

| Entidad | Estados |
|---|---|
| Inscripción | NO APTO (o EN REVISIÓN) · APTO · ANULADO (internamente PENDIENTE · ACTIVO · ANULADO) |
| Pago | LIBRE · REGISTRADO (internamente PENDIENTE · ASOCIADO · OBSERVADO) |
| Obligación de pago | PENDIENTE · PARCIAL · PAGADO · EXONERADO · ANULADO |
| Validación de pago | PENDIENTE · VERIFICADO · RECHAZADO |
| Proceso | HABILITADO · DESHABILITADO · CERRADO |

---

## 11. Reglas automáticas que conviene conocer

1. **Cierre de procesos:** los procesos cuya fecha de fin ya pasó se marcan como `CERRADO` automáticamente.
2. **Modalidad por año de egreso:** si el proceso no define el año máximo para ORDINARIO, se usa el año anterior al de inicio del proceso.
3. **Código de inscripción:** dos últimos dígitos del año + número de periodo (tomados del nombre del proceso) + correlativo de 4 dígitos. Por ejemplo, la primera del proceso `2026-II` es `2620001`. Las inscripciones eliminadas cuentan, para no reutilizar códigos.
4. **Capacidad de aulas:** se cuentan todas las inscripciones no anuladas del aula; al anular, el cupo se libera.
5. **Vigencias:** las reglas de pago se validan contra la fecha del día.
6. **Recaudación:** lo esperado es la suma de las obligaciones de las inscripciones no anuladas; lo recaudado, la suma de sus pagos verificados.
7. **Ubigeo:** al abrir el buscador de ubigeo sin escribir se ofrecen los distritos de Ucayali, y al buscar, Ucayali aparece primero.
8. **Exportación para Admisión y el Drive:** el Excel con el formato CEPRE empieza con `NRO_REG` (código de inscripción) y `FECHA_Y_HORA`, en orden de registro. En la hoja `DATA CEPRE-UNU` del Drive, en cambio, `NRO_REG` es el N° registro Drive. Usa los códigos de Admisión del proceso cuando están registrados; si no, muestra los nombres de la sede y la carrera.
9. **Sincronización con el Drive:** cada 10 minutos (y con el botón `Drive` del listado) el sistema actualiza, mediante un Apps Script, las hojas `DATA CEPRE-UNU {periodo}` y `PAGOS {periodo}` y las fotos del Drive de CEPRE UNU virtual, en `PROCESOS/{periodo}/MATRÍCULA`. En `DATA`, la fila de cada alumno se reconoce por su DNI y lleva en `NRO_REG` su N° registro Drive (el correlativo 1, 2, 3… del proceso, asignado al registrar la inscripción; no cambia si se anula otra): el sistema escribe sus columnas y conserva las de la asistencia, cuyos enlaces el script completa para los alumnos nuevos (en un proceso nuevo, el CEPRE escribe a mano el primero). Así el buscador de estudiantes muestra el aula al día aunque el sistema solo funcione en la red local.
10. **Edición de la postulación:** año de egreso, modalidad, sede, carrera o turno se cambian con confirmación y motivo; si cambia el turno se reasigna el aula. Al corregir el año de egreso se propone la modalidad que le corresponde (el personal puede elegir otra) y las carreras pasan a ser las de esa modalidad; corregir el año o la modalidad no se cobra, y tampoco la nueva carrera cuando la nueva modalidad no ofrece la actual en su sede (solo se cobra el cambio de carrera real). El cambio de carrera y el de turno se cobran por separado: cada uno necesita su regla de pago vigente hoy (sus fechas dicen cuándo se permite) y un pago LIBRE del DNI del postulante que alcance el monto; el pago queda REGISTRADO en una obligación aparte y no cambia el estado de la inscripción. El cambio de solo la sede no se cobra. Cada cambio queda en el historial de la inscripción, con el pago usado.
11. **Modalidad:** se sugiere por el año de egreso; el personal puede elegir otra habilitada y solo se ofrecen las carreras de esa sede y modalidad. En el portal siempre es la sugerida.
12. **Pagos faltantes del TXT:** los que `Asociar pendientes` no asocia por DNI se asocian a mano desde el detalle de la importación; si el DNI del pago es otro, se exige un motivo que queda en la validación.
13. **Foto en el asistente:** desde el paso 2 la ficha lateral muestra la foto registrada para el DNI (o permite subirla, solo al personal).
14. **Exonerados:** las reglas de S/ 0 (Parentesco UNU) se inscriben como `Sin costo`, sin pago, y la obligación queda `EXONERADO`. Un N° de constancia no se repite entre postulantes distintos. Toda regla que pide documento exige subir el escaneado, en el asistente del personal y en el portal; las del portal quedan en revisión y no se aprueban sin él. Una inscripción en línea que no se verifica se anula. Con el código de autorización del proceso, una beca o exoneración cuyo documento aún no se emite continúa y queda en revisión.
15. **Aulas virtuales:** no tienen piso ni lugar; el enlace de la clase se ve en el detalle y, si la inscripción es APTO, en la consulta del portal.

---

## 12. Observaciones pendientes

| # | Observación | Impacto | Sugerencia |
|---|---|---|---|
| 1 | `.env.example` usa `SESSION_DRIVER=database` y `CACHE_STORE=database`, pero no existen migraciones para las tablas `sessions` ni `cache`. | Una instalación hecha desde `.env.example` da error 500. `.env.red-local.example` usa `file` y no tiene el problema. | Crear las migraciones o cambiar el ejemplo a `file`. |
| 2 | Solo se pueden anular inscripciones APTO o en revisión. | Una inscripción NO APTO hecha por el personal, que no llegó al mínimo, ocupa aula hasta completarse. | Permitir anularlas o liberar su aula al cerrar el proceso. |
