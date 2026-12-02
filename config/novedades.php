<?php

/*
|--------------------------------------------------------------------------
| Novedades del sistema
|--------------------------------------------------------------------------
|
| Registro de lo que cambia en cada versión, de la más reciente a la más
| antigua. La primera versión de la lista es la versión actual del sistema:
| se muestra en el menú lateral y, mientras un usuario no la vea, al entrar
| se le abre el aviso con sus cambios.
|
| Cada cambio puede indicar:
|   - modulo:  dónde está (se muestra como etiqueta);
|   - pasos:   cómo usarlo, en pasos cortos;
|   - ruta:    nombre de la ruta de la pantalla ("Ir a la pantalla");
|   - permiso: acción que debe tener el usuario para ver el cambio. Sin
|              permiso, lo ven todos.
|
| Para publicar una versión nueva, agréguela al inicio de la lista.
|
*/

return [
    'versiones' => [
        [
            'version' => '1.7',
            'fecha' => '2026-12-02',
            'titulo' => 'Observaciones de las pruebas',
            'resumen' => 'Cambios pedidos tras las pruebas del sistema: estados APTO y NO APTO, cobro de los cambios de carrera y de turno, aulas virtuales, código de autorización para becas y exoneraciones, y el carnet junto con la ficha.',
            'cambios' => [
                [
                    'titulo' => 'Identidad étnica opcional',
                    'modulo' => 'Nueva inscripción',
                    'descripcion' => 'En los datos del postulante, la identidad étnica ya no es obligatoria, ni en el asistente del personal ni en el portal.',
                    'pasos' => [
                        'En el paso 2 del asistente, "Identidad étnica" ya no lleva asterisco.',
                        'Si el postulante no la indica, déjela vacía y continúe.',
                    ],
                    'ruta' => 'inscripciones.crear',
                    'permiso' => 'inscripcion_crear',
                ],
                [
                    'titulo' => 'Becas y exoneraciones con el documento en trámite',
                    'modulo' => 'Nueva inscripción',
                    'descripcion' => 'Si la resolución o constancia aún no se emite, el responsable de la matrícula deja continuar la inscripción con un código de autorización. La inscripción queda EN REVISIÓN hasta que se suba el documento.',
                    'pasos' => [
                        'El responsable define el código en Configuración académica > Procesos > Editar > "Código de autorización". Se guarda cifrado: después nadie puede verlo, solo cambiarlo.',
                        'En el paso 1 del asistente, al elegir la beca o la exoneración, marque "La resolución aún no está emitida" (o "La constancia…") y escriba el código.',
                        'Termine los 4 pasos: la inscripción queda EN REVISIÓN.',
                        'Cuando llegue el documento, en el detalle de la inscripción (panel Pago) pulse "Subir" y luego "Aprobar revisión".',
                    ],
                    'ruta' => 'inscripciones.crear',
                    'permiso' => 'inscripcion_crear',
                ],
                [
                    'titulo' => 'El carnet sale con la ficha',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Al imprimir la ficha de matrícula de una inscripción APTA, el carnet sale en la segunda hoja del mismo PDF.',
                    'pasos' => [
                        'Abra el detalle de la inscripción y pulse "Ficha".',
                        'Imprima las dos hojas: la ficha y el carnet.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
                [
                    'titulo' => 'Reglas de pago para cambiar de carrera o de turno',
                    'modulo' => 'Configuración académica',
                    'descripcion' => 'El cambio de carrera y el de turno tienen cada uno su regla de pago. Sus fechas dicen cuándo se permite el cambio y su monto, cuánto se cobra.',
                    'pasos' => [
                        'En Mantenedores > Conceptos de pago, cada concepto tiene un "Uso": Inscripción, Cambio de carrera, Cambio de turno u Otro.',
                        'En Reglas de pago, cree la regla del concepto de cambio con su monto y sus fechas de vigencia.',
                        'Fuera de esas fechas el cambio no se permite. Con una regla de S/ 0, el cambio no pide pago.',
                    ],
                    'ruta' => 'reglas-pago.index',
                    'permiso' => 'regla_pago_indice',
                ],
                [
                    'titulo' => 'El cambio de carrera o de turno se cobra',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Al editar la postulación, cambiar la carrera o el turno pide el pago del cambio: un pago libre del mismo DNI que cubra el monto de la regla.',
                    'pasos' => [
                        'El postulante paga el cambio en el banco, o usted registra el pago en Inscripciones > Pagos.',
                        'En el detalle de la inscripción pulse "Editar postulación" y elija la nueva carrera o turno.',
                        'En "Pago del cambio de carrera" o "Pago del cambio de turno" elija el pago del postulante. Si el cambio no está habilitado en esas fechas, el sistema lo avisa.',
                        'Escriba el motivo y confirme: el pago queda en el panel Pago y el cambio en el "Historial de cambios".',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_editar',
                ],
                [
                    'titulo' => 'Aulas virtuales',
                    'modulo' => 'Mantenedores',
                    'descripcion' => 'Un aula puede ser virtual: en lugar de piso y lugar lleva el enlace de la clase (Meet, Zoom u otro).',
                    'pasos' => [
                        'En Mantenedores > Aulas, cree o edite el aula y marque "Aula virtual".',
                        'Escriba el "Enlace de la clase" y guarde.',
                        'El enlace aparece en el detalle de la inscripción y, en la consulta del portal, el postulante ve el botón "Entrar a la clase virtual".',
                    ],
                    'ruta' => 'mantenedor-aulas.index',
                    'permiso' => 'aula_indice',
                ],
                [
                    'titulo' => 'Aulas por turno',
                    'modulo' => 'Configuración académica',
                    'descripcion' => 'Cada turno del proceso tiene sus propias aulas. Al inscribir, el postulante va a un aula de su turno.',
                    'pasos' => [
                        'En Configuración académica > Aulas por proceso, elija el proceso y el turno.',
                        'Pulse "Asignar aulas" y marque las aulas de ese turno.',
                    ],
                    'ruta' => 'aulas.index',
                    'permiso' => 'aula_proceso_indice',
                ],
                [
                    'titulo' => 'Turnos con sus aulas y la lista por aula',
                    'modulo' => 'Mantenedores',
                    'descripcion' => 'La pantalla de turnos muestra cuántas aulas y estudiantes tiene cada turno en el proceso actual, y descarga la lista de estudiantes por aula.',
                    'pasos' => [
                        'En Mantenedores > Turnos, revise las columnas de aulas y estudiantes.',
                        'En el menú de acciones del turno, elija "Lista de estudiantes por aula" para descargar el PDF.',
                    ],
                    'ruta' => 'turnos.index',
                    'permiso' => 'turno_indice',
                ],
                [
                    'titulo' => 'El carnet muestra el proceso',
                    'modulo' => 'Carnet',
                    'descripcion' => 'El carnet indica el nombre del proceso (por ejemplo, 2026-I).',
                    'pasos' => [
                        'No hay que configurar nada: el nombre sale del proceso de la inscripción.',
                        'Puede revisarlo con "Ver carnet de muestra (PDF)" en Configuración académica > Carnet.',
                    ],
                    'ruta' => 'carnet.configuracion',
                    'permiso' => 'parametro_indice',
                ],
                [
                    'titulo' => 'APTO y NO APTO',
                    'modulo' => 'Inscripciones y reportes',
                    'descripcion' => 'Las inscripciones que antes decían ACTIVA ahora dicen APTO, y las que decían PENDIENTE dicen NO APTO: en el listado, los filtros, el detalle, el inicio, los reportes, el Excel y el portal.',
                    'pasos' => [
                        'En Inscripciones, filtre por estado APTO o NO APTO.',
                        'En Reporte de inscripciones, las tarjetas y el gráfico muestran los aptos y los no aptos.',
                        'El Excel del reporte agrega al final el aula, el turno y el estado (APTO o NO APTO).',
                    ],
                    'ruta' => 'reportes.inscripciones.index',
                    'permiso' => 'reporte_inscripcion_indice',
                ],
                [
                    'titulo' => 'Novedades del sistema',
                    'modulo' => 'Todo el sistema',
                    'descripcion' => 'Cada actualización queda registrada aquí, con lo que cambió y cómo usarlo. La primera vez que entra después de una actualización, el sistema le muestra lo nuevo.',
                    'pasos' => [
                        'Abra esta pantalla con el número de versión, abajo a la izquierda del menú.',
                    ],
                ],
            ],
        ],
        [
            'version' => '1.6',
            'fecha' => '2026-11-30',
            'titulo' => 'Exonerados y documentos escaneados',
            'resumen' => 'Los exonerados se inscriben sin pago y toda beca o exoneración exige su documento escaneado.',
            'cambios' => [
                ['titulo' => 'Inscripción sin costo', 'descripcion' => 'Los exonerados (por ejemplo, Parentesco UNU) se inscriben con la opción "Sin costo" del paso 1, sin registrar un pago, y quedan como EXONERADOS.'],
                ['titulo' => 'Documento escaneado obligatorio', 'descripcion' => 'Toda modalidad que pide constancia o resolución exige subirla escaneada en el asistente. El detalle de la inscripción permite subirla o reemplazarla.'],
                ['titulo' => 'Becas y exonerados en el portal', 'descripcion' => 'En el portal, el exonerado se inscribe con "Sin costo" y sube su constancia, y la beca sube su resolución. La inscripción queda en revisión hasta verificar el documento original.'],
                ['titulo' => 'Otros ajustes', 'descripcion' => 'Los pagos manuales ya no admiten importe 0 y la barra superior tiene el botón "Portal del postulante".'],
            ],
        ],
        [
            'version' => '1.5',
            'fecha' => '2026-11-24',
            'titulo' => 'Oferta por modalidad y edición de la postulación',
            'resumen' => 'Más control sobre la oferta del proceso, la modalidad y los pagos del banco.',
            'cambios' => [
                ['titulo' => 'Carreras por modalidad', 'descripcion' => 'La oferta del proceso define las carreras de cada sede por modalidad, y en el asistente el personal puede cambiar la modalidad sugerida por el año de egreso.'],
                ['titulo' => 'Editar la postulación', 'descripcion' => 'Se puede cambiar la sede, la carrera o el turno de una inscripción, con confirmación e historial de cambios.'],
                ['titulo' => 'Pagos del banco con otro DNI', 'descripcion' => 'Los pagos libres de una importación se pueden asociar a mano a una inscripción, aunque el DNI del pago sea otro, indicando el motivo.'],
                ['titulo' => 'Otros ajustes', 'descripcion' => 'La foto del postulante aparece desde el paso 2, los procesos se nombran con el periodo en romanos (2026-I) y el listado de inscripciones sincroniza con el Drive.'],
            ],
        ],
        [
            'version' => '1.4',
            'fecha' => '2026-11-21',
            'titulo' => 'Gráficos y mejoras del asistente',
            'resumen' => 'El inicio y los reportes muestran gráficos, y el asistente ayuda más al registrar.',
            'cambios' => [
                ['titulo' => 'Gráficos', 'descripcion' => 'El inicio y el reporte de inscripciones muestran gráficos (también como tabla), la recaudación y la ocupación de las aulas.'],
                ['titulo' => 'Asistente más claro', 'descripcion' => 'Los errores se marcan en rojo en el campo; el paso 1 avisa si no hay un pago libre; con 8 dígitos se elige DNI solo; la lengua materna incluye CASTELLANO y el ubigeo ofrece primero Ucayali.'],
                ['titulo' => 'Listado y portal', 'descripcion' => 'El listado de inscripciones muestra la foto del postulante y la consulta del portal avisa cuando el pago existe pero falta inscribirse.'],
            ],
        ],
        [
            'version' => '1.3',
            'fecha' => '2026-11-21',
            'titulo' => 'Nueva interfaz',
            'resumen' => 'El sistema se renovó por completo; los módulos y permisos siguen siendo los mismos.',
            'cambios' => [
                ['titulo' => 'Pantallas más rápidas', 'descripcion' => 'Las pantallas cambian sin recargar la página, los formularios se abren en un panel a la derecha y los mensajes aparecen abajo a la derecha.'],
                ['titulo' => 'Confirmaciones', 'descripcion' => 'Las acciones delicadas (eliminar, anular, cambiar de estado) piden confirmación en un diálogo.'],
                ['titulo' => 'Menú y tema', 'descripcion' => 'El menú lateral agrupa los módulos en secciones que se pliegan, y el tema claro u oscuro se elige con el botón de la barra superior.'],
            ],
        ],
        [
            'version' => '1.2',
            'fecha' => '2026-11-18',
            'titulo' => 'Pago primero y portal del postulante',
            'resumen' => 'La inscripción empieza por el pago y el postulante puede inscribirse en línea.',
            'cambios' => [
                ['titulo' => 'Pago primero', 'descripcion' => 'El pago se valida primero y el asistente tiene 4 pasos. La modalidad se asigna según el año de egreso.'],
                ['titulo' => 'Oferta de cada proceso', 'descripcion' => 'Cada proceso define sus propias modalidades y carreras por sede.'],
                ['titulo' => 'Portal y documentos', 'descripcion' => 'Se agregaron los pagos manuales, el portal del postulante con revisión, las fotos, la ficha de matrícula, el carnet con QR y los códigos de Admisión.'],
            ],
        ],
    ],
];
