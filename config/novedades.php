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
|              permiso, lo ven todos;
|   - captura: imagen de la pantalla (ruta dentro de public/assets), su
|              descripción y las marcas numeradas que señalan cada paso
|              (paso: número del paso; x, y: posición en % de la imagen).
|              Las capturas se toman con los datos de prueba, nunca con
|              datos reales de postulantes.
|
| Para publicar una versión nueva, agréguela al inicio de la lista.
|
*/

return [
    'versiones' => [
        [
            'version' => '1.8.6',
            'fecha' => '2026-12-16',
            'titulo' => 'Corregir los nombres y el DNI de una inscripción',
            'resumen' => 'Los datos personales de una inscripción ya registrada (nombres, DNI, nacimiento, contacto y perfil) se corrigen desde su detalle, con el motivo en el historial. Si se corrige el DNI, la foto pasa al documento nuevo y el Drive mueve la fila del alumno con su asistencia. Y en la hoja PAGOS del Drive, N° REG. pasa a ser el N° registro Drive del alumno.',
            'cambios' => [
                [
                    'titulo' => 'Corregir datos personales',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Si al registrar se escribió mal el nombre, el DNI u otro dato del postulante, se corrige con "Corregir datos" en el detalle de la inscripción, o con "Corregir datos personales" en su menú del listado. La pantalla tiene los mismos campos del registro; con DNI, "Consultar RENIEC" trae los apellidos y nombres tal como figuran en el documento. Antes de guardar se muestran los datos que cambian y se pide el motivo, que queda en el historial de la inscripción. Si se corrige el DNI, la inscripción conserva sus pagos y la foto pasa al documento nuevo. Si ese DNI ya estaba registrado (por ejemplo, de un proceso anterior), la inscripción pasa a ese registro; si ya tiene una inscripción en el mismo proceso, la pantalla lo avisa y no deja guardar hasta anular la que sobra. Los nombres se guardan con un solo espacio entre palabras. Continuar registro ya no cambia el documento de una inscripción registrada: se corrige desde aquí. Se puede corregir una inscripción que no esté anulada; requiere el permiso para editar inscripciones.',
                    'pasos' => [
                        'En Inscripciones, abra el detalle de la inscripción y pulse "Corregir datos".',
                        'Corrija los datos que estén mal. Para el DNI, escriba el correcto y pulse "Consultar RENIEC" para traer los nombres.',
                        'Pulse "Revisar y confirmar", revise los cambios, escriba el motivo y pulse "Confirmar corrección".',
                        'Vuelva a imprimir la ficha y el carnet.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_editar',
                    'captura' => [
                        'imagen' => 'novedades/1.8.6/corregir-datos.webp',
                        'descripcion' => 'Corregir datos personales de una inscripción: identificación con Consultar RENIEC y lo que pasa al corregir el documento.',
                        'marcas' => [
                            ['paso' => 2, 'x' => 22.3, 'y' => 70.4],
                            ['paso' => 2, 'x' => 41.9, 'y' => 70.4],
                        ],
                    ],
                ],
                [
                    'titulo' => 'El Drive sigue al alumno con el DNI corregido',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Cuando se corrige el DNI de un alumno, la siguiente sincronización cambia el DNI de su fila en la hoja DATA, en vez de quitarla y crear otra: conserva su asistencia (EST_ASIST) y las columnas que el CEPRE llenó a mano, y su enlace de asistencia y su QR pasan al DNI nuevo. Su foto en la carpeta FOTOS se renombra con el DNI nuevo. La vista previa de la sincronización muestra las filas que pasarían al documento corregido. Para que funcione, el script del Drive se actualiza una vez en la PC (ver CONFIGURACION_DRIVE_CEPRE.md).',
                    'pasos' => [
                        'Corrija el DNI con "Corregir datos" en el detalle de la inscripción.',
                        'En Inscripciones, pulse "Drive" o espere la sincronización automática.',
                        'En la hoja DATA, la fila del alumno aparece con el DNI nuevo y su asistencia.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_exportar_excel',
                ],
                [
                    'titulo' => 'N° REG. de la hoja PAGOS',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'En la hoja PAGOS del Drive, la columna N° REG. mostraba el código de inscripción del sistema. Ahora muestra el N° registro Drive del alumno, el mismo de NRO_REG en la hoja DATA, para ubicar su pago con ese número. Los pagos libres siguen con "-". La hoja se actualiza en la siguiente sincronización.',
                    'pasos' => [
                        'En Inscripciones, pulse "Drive" o espere la sincronización automática.',
                        'En la hoja PAGOS, el N° REG. de cada pago coincide con el NRO_REG del alumno en la hoja DATA.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_exportar_excel',
                ],
            ],
        ],
        [
            'version' => '1.8.5',
            'fecha' => '2026-12-14',
            'titulo' => 'La ficha muestra dónde se pagó y el Drive se llena solo',
            'resumen' => 'Los pagos que llegan en el TXT del banco se registran con su ubicación, la cuenta recaudadora, y la ficha de matrícula la imprime; la ubicación se configura en el sistema. Y la sincronización con el Drive escribe en las carpetas que ya usa el CEPRE, conserva la asistencia y sube las fotos.',
            'cambios' => [
                [
                    'titulo' => 'Ubicación de los pagos del TXT',
                    'modulo' => 'Pagos',
                    'descripcion' => 'Los pagos importados del TXT quedaban sin ubicación y la ficha de matrícula mostraba "-" en esa columna. Ahora se registran con RECAUDACIÓN BBVA N° 13248, y los que ya estaban importados se completaron con ella. La ubicación se cambia con el botón "Ubicación del TXT" de Importaciones TXT: los próximos TXT se registran con la nueva y los pagos ya importados conservan la suya. Los pagos manuales siguen usando la ubicación que se elige al registrarlos (Admisión, Posgrado u otra cuenta de la UNU). Cambiar la ubicación requiere el permiso para editar pagos.',
                    'pasos' => [
                        'En Inscripciones > Pagos, abra "Importaciones TXT" y pulse "Ubicación del TXT".',
                        'Escriba la nueva ubicación y pulse "Guardar".',
                        'Al importar el próximo TXT, la revisión indica con qué ubicación se registrarán sus pagos.',
                    ],
                    'ruta' => 'pagos.importaciones',
                    'permiso' => 'pago_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8.5/ubicacion-txt.webp',
                        'descripcion' => 'Diálogo "Ubicación de los pagos del TXT" con la cuenta recaudadora actual.',
                        'marcas' => [
                            ['paso' => 2, 'x' => 7.5, 'y' => 35.2],
                            ['paso' => 2, 'x' => 72.3, 'y' => 85.1],
                        ],
                    ],
                ],
                [
                    'titulo' => 'El Drive del CEPRE se llena solo',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'La sincronización con el Drive usa las carpetas del CEPRE: PROCESOS › {proceso} › MATRÍCULA, con DATA, FOTOS y PAGOS del proceso; si faltan, las crea. En la hoja DATA, cada alumno ocupa una fila reconocida por su DNI, con su N° registro Drive en NRO_REG, con las mismas columnas de siempre: el sistema escribe sus datos, su aula y su pago, y conserva las columnas de la asistencia (EST_ASIST, URL_ASIST y URL_QR). A los alumnos nuevos les completa el enlace de asistencia y el QR, con el mismo formato que los demás; en un proceso nuevo, el CEPRE escribe a mano el enlace del primer alumno. Las fotos se suben a FOTOS con el nombre del DNI y la columna FOTO enlaza a cada una. Los datos de los alumnos se corrigen en el sistema, no en la hoja. La sincronización se activa en la PC (ver CONFIGURACION_DRIVE_CEPRE.md).',
                    'pasos' => [
                        'En Inscripciones, pulse "Drive" para actualizar el Drive al momento; además se actualiza solo cada 10 minutos.',
                        'Revise en el Drive la hoja DATA del proceso y la carpeta de fotos.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_exportar_excel',
                ],
                [
                    'titulo' => 'N° registro Drive',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Cada inscripción recibe al registrarse su N° registro Drive: el correlativo 1, 2, 3… del proceso, el que va en NRO_REG de la hoja DATA. No cambia: si se anula una inscripción, los demás alumnos conservan su número. Las inscripciones que ya existían se numeraron por orden de registro, sin las anuladas. Se ve en el detalle de la inscripción, junto al proceso.',
                    'pasos' => [
                        'En Inscripciones, abra el detalle de una inscripción.',
                        'Debajo del nombre del postulante aparece su N° registro Drive.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
            ],
        ],
        [
            'version' => '1.8.4',
            'fecha' => '2026-12-14',
            'titulo' => 'Corregir el año de egreso y ver el aula en el QR',
            'resumen' => 'Al editar la postulación ya se puede corregir el año de egreso: el sistema propone la modalidad que le corresponde, sin cobrar el cambio, ni la carrera si la nueva modalidad no ofrece la que tenía. Y la página del QR del carnet muestra la foto del estudiante y, al final, su aula con el turno.',
            'cambios' => [
                [
                    'titulo' => 'Corregir el año de egreso y la modalidad',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Si el postulante se equivocó en el año de egreso, Editar postulación ahora lo corrige junto con la sede, la carrera y el turno. Al escribir el año, el sistema propone la modalidad que corresponde, como en el alta: ORDINARIO para quien ya terminó la secundaria y EXTRAORDINARIO O RESERVA para quien aún está en el colegio; el personal puede elegir otra si el caso lo amerita. La carrera se mantiene si la nueva modalidad la ofrece en la sede. Si no la ofrece, hay que elegir otra, y ese cambio tampoco se cobra porque lo impone la corrección: la pantalla avisa "El cambio de carrera es sin costo". Si la nueva modalidad sí ofrece la carrera y aun así se elige otra, es un cambio real y se cobra como siempre. Corregir el año o la modalidad no se cobra y los pagos registrados se mantienen. El cambio queda en el historial con su motivo.',
                    'pasos' => [
                        'En Inscripciones, abra el menú de la inscripción y elija "Editar postulación".',
                        'Corrija el "Año de egreso" y revise la modalidad que propone el sistema.',
                        'Revise la sede y la carrera, pulse "Revisar y confirmar" y escriba el motivo.',
                        'Vuelva a imprimir la ficha y el carnet.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_editar',
                    'captura' => [
                        'imagen' => 'novedades/1.8.4/corregir-anio-egreso.webp',
                        'descripcion' => 'Editar postulación con el año de egreso corregido a 2028: el sistema propone EXTRAORDINARIO O RESERVA y conserva la carrera.',
                        'marcas' => [
                            ['paso' => 2, 'x' => 3.6, 'y' => 26.2],
                            ['paso' => 2, 'x' => 24.1, 'y' => 26.2],
                            ['paso' => 3, 'x' => 3.6, 'y' => 61.6],
                            ['paso' => 3, 'x' => 33.1, 'y' => 90.0],
                        ],
                    ],
                ],
                [
                    'titulo' => 'El QR muestra la foto y el aula',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Al leer el QR del carnet, la página muestra arriba la foto del estudiante, para compararla con quien porta el carnet, y al final su aula, con el piso y el local, y el turno con su horario: así el estudiante sabe a qué aula ir. La foto y el aula salen solo si la inscripción tiene carnet (APTO o con la primera cuota pagada); en una anulada no se muestran.',
                    'permiso' => 'inscripcion_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8.4/qr-foto-aula.webp',
                        'descripcion' => 'Página del QR de un carnet válido: la foto arriba y, al final, el aula con el turno.',
                    ],
                ],
            ],
        ],
        [
            'version' => '1.8.3',
            'fecha' => '2026-12-11',
            'titulo' => 'Carnet con la primera cuota y a la medida de la mica',
            'resumen' => 'El alumno NO APTO que ya pagó la primera cuota vuelve a tener carnet. Al leer el QR, el carnet dice que aún no es APTO y cuánto le falta pagar; cuando completa el pago, el mismo carnet sale válido, sin reimprimirlo. Además, el carnet mide 18,62 × 6,2 cm, para que entre en la mica.',
            'cambios' => [
                [
                    'titulo' => 'Carnet para quien pagó la primera cuota',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'En la 1.8.2, el alumno NO APTO no tenía carnet. Ahora lo tiene si ya pagó la primera cuota: el botón Carnet vuelve a aparecer en el detalle de la inscripción y en su menú, el carnet sale en la segunda hoja de la ficha y en los carnets en lote, y el postulante lo descarga en el portal. No tienen carnet las inscripciones anuladas, las que están en revisión ni las que aún no registran su pago. El enlace del aula virtual sigue siendo solo para los APTO.',
                    'pasos' => [
                        'Al terminar una inscripción con la primera cuota, use el botón "Carnet" del detalle.',
                        'Para una inscripción NO APTO anterior, abra su menú y elija "Carnet (PDF)".',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
                [
                    'titulo' => 'El QR dice si el alumno ya es APTO',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Al leer el QR del carnet de un alumno que debe parte del pago, la página dice NO APTO · PAGO INCOMPLETO, en amarillo, y cuánto le falta pagar. Cuando completa el pago, el mismo carnet sale CARNET VÁLIDO, en verde, sin reimprimirlo. El de una inscripción anulada sigue saliendo CARNET NO VÁLIDO, en rojo.',
                    'permiso' => 'inscripcion_indice',
                ],
                [
                    'titulo' => 'El carnet entra en la mica',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Antes el carnet medía 19,7 × 5,45 cm y no entraba en la mica. Ahora mide 18,62 × 6,2 cm, frente y reverso juntos: cada cara, 9,31 × 6,2 cm. Los datos largos, como el nombre de una carrera de Educación Secundaria, pasan a la línea siguiente sin agrandarlo. La medida es la misma en el carnet suelto, en los carnets en lote y en la segunda hoja de la ficha.',
                    'pasos' => [
                        'Al imprimir el carnet, elija la escala "Tamaño real" o 100 %, no "Ajustar a la página": si no, sale más pequeño.',
                        'Recorte por el borde exterior verde.',
                        'Vuelva a imprimir los carnets que no entraban en la mica.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
            ],
        ],
        [
            'version' => '1.8.2',
            'fecha' => '2026-12-11',
            'titulo' => 'APTO con el pago completo, carnet y ficha',
            'resumen' => 'La inscripción queda APTO solo cuando el pago está completo: con la primera cuota queda NO APTO hasta pagar el resto. En el carnet, el nombre largo de una carrera ya no llega hasta la foto, y la foto del carnet y la de la ficha llevan un marco.',
            'cambios' => [
                [
                    'titulo' => 'APTO solo con el pago completo',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Con la primera cuota el alumno se inscribe, pero queda NO APTO hasta completar el pago. Al registrar el pago que completa el total, por ejemplo los S/ 550 en dos cuotas, pasa solo a APTO. El pago único y las modalidades de Parentesco UNU, beca y media beca, que se pagan completas al inscribirse, quedan APTO como antes. Las inscripciones que estaban APTO con la segunda cuota pendiente pasaron a NO APTO. Mientras sea NO APTO, el alumno no tiene carnet, el QR de un carnet ya impreso figura como NO VÁLIDO y el portal no le muestra el enlace del aula virtual.',
                    'pasos' => [
                        'En Inscripciones, filtre por estado NO APTO para ver quién debe parte del pago.',
                        'Para registrar la cuota que falta, abra el menú de la inscripción y elija "Validar pago": al completar el total, la inscripción pasa a APTO.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
                [
                    'titulo' => 'También se anula una inscripción NO APTO',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Antes, Anular solo aparecía en las inscripciones APTO o en revisión. Ahora aparece también en las NO APTO, por ejemplo cuando el alumno se retira sin completar el pago.',
                    'pasos' => [
                        'En Inscripciones, abra el menú de la inscripción y elija "Anular".',
                        'Escriba el motivo y confirme: el cupo del aula se libera.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_estado',
                ],
                [
                    'titulo' => 'Los datos largos del carnet ya no chocan con la foto',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Antes, cuando la carrera tenía un nombre largo, como CIENCIAS DE LA COMUNICACIÓN, el texto llegaba hasta la foto y la última letra quedaba debajo de ella. Ahora la carrera, la modalidad, los apellidos y los nombres largos pasan a la línea siguiente sin tocar la foto.',
                    'pasos' => [
                        'En Inscripciones, abra el menú de la inscripción y elija "Carnet (PDF)" o "Ficha (PDF)".',
                        'Vuelva a imprimir los carnets en los que la carrera se veía cortada.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
                [
                    'titulo' => 'La foto lleva marco en el carnet y en la ficha',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'La foto de la ficha de matrícula lleva un marco negro, y la del carnet uno verde, del color del carnet. Además, la foto ya no sale un poco ensanchada: se imprime con la misma proporción con que se guardó.',
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                ],
            ],
        ],
        [
            'version' => '1.8.1',
            'fecha' => '2026-12-10',
            'titulo' => 'Colegios, distritos, DNI de los pagos y permisos',
            'resumen' => 'El catálogo de colegios se reemplazó por el de códigos modulares del CEPRE y la lista de distritos ahora es la oficial del RENIEC. Ahora se puede corregir el DNI de un pago del banco cuando el alumno pagó con un DNI equivocado o con el de un familiar. Además, los permisos del sistema quedan protegidos: editarlos ya no quita el acceso a los roles que los tienen. También se corrigió el aviso que impedía registrar inscripciones con una regla de pago sin fecha de fin, y la foto estirada en la revisión.',
            'cambios' => [
                [
                    'titulo' => 'Nuevo catálogo de colegios',
                    'modulo' => 'Mantenedores',
                    'descripcion' => 'El catálogo de colegios se reemplazó por el de códigos modulares que entregó el CEPRE: ahora tiene 26 725 colegios de todo el país, cada uno en su distrito correcto y con su nivel (Secundaria, Secundaria de Adultos, Básica Alternativa…). Antes muchos colegios aparecían en otro distrito, por ejemplo los de Padre Abad en Atalaya, y faltaban los de varios distritos.',
                    'pasos' => [
                        'En el paso de información general, busque el colegio por su nombre o su código modular. Debajo de cada resultado aparece su nivel: elija el que corresponde, porque hay colegios con el mismo nombre en varios niveles.',
                        'Los colegios que no estaban antes no tienen tipo: aparecen tanto con "Colegio nacional" como con "Colegio particular", y la inscripción guarda el tipo que usted eligió.',
                        'Si un colegio tiene un dato equivocado, corríjalo en Mantenedores › Colegios.',
                    ],
                    'ruta' => 'mantenedor-colegios.index',
                    'permiso' => 'colegio_indice',
                ],
                [
                    'titulo' => 'Lista de distritos del RENIEC',
                    'modulo' => 'Nueva inscripción',
                    'descripcion' => 'La lista de distritos (ubigeos) ahora es la oficial del RENIEC, la misma del DNI. Se agregaron 18 distritos que faltaban, como Huipoca y Alto Trujillo, y se corrigieron los nombres equivocados. Boquerón tenía el código de Huipoca: ahora tiene el suyo, y quien lo eligió pasa con él. Ya no se ofrecen los códigos antiguos, de cuando algunas provincias no existían, como Masisea en Loreto.',
                    'pasos' => [
                        'En el paso de datos personales, busque el distrito de nacimiento y el de domicilio por su nombre, su provincia o su código.',
                        'Huipoca y Boquerón, en Padre Abad, ya aparecen cada uno con su propio código.',
                    ],
                    'ruta' => 'inscripciones.crear',
                    'permiso' => 'inscripcion_crear',
                ],
                [
                    'titulo' => 'Corregir el DNI de un pago del banco',
                    'modulo' => 'Pagos',
                    'descripcion' => 'Ahora, si el alumno pagó con un DNI equivocado o con el de un familiar, puede corregir el DNI del pago para que el sistema lo encuentre con el DNI del postulante. Solo cambia el DNI: la fecha, la operación y el importe del banco quedan igual, y el DNI del banco se sigue mostrando debajo. Solo se corrigen los pagos del TXT que siguen LIBRES.',
                    'pasos' => [
                        'En Pagos, busque el pago por el DNI con que se pagó o por el número de operación.',
                        'Abra el menú del pago y elija "Corregir DNI".',
                        'Escriba el DNI correcto del postulante y el motivo, y pulse "Corregir DNI". El motivo queda en la observación del pago.',
                        'El pago ya aparece con el DNI del postulante: inscríbalo como siempre.',
                    ],
                    'ruta' => 'pagos.index',
                    'permiso' => 'pago_editar',
                    'captura' => [
                        'imagen' => 'novedades/1.8.1/corregir-dni.webp',
                        'descripcion' => 'Ventana "Corregir DNI" de un pago hecho con el DNI de la madre.',
                        'marcas' => [
                            ['paso' => 3, 'x' => 4.9, 'y' => 50.9],
                            ['paso' => 3, 'x' => 4.9, 'y' => 67.9],
                            ['paso' => 3, 'x' => 67.9, 'y' => 91.4],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Los permisos del sistema están protegidos',
                    'modulo' => 'Seguridad',
                    'descripcion' => 'Antes, al editar un permiso en Seguridad › Permisos, su clave cambiaba con el nombre y los roles que lo tenían dejaban de ver el módulo: por eso los usuarios con el permiso PAGOS no veían Pagos. Ahora la clave no cambia al editar, y la actualización reparó los permisos afectados. Los roles conservan las acciones que ya tenían marcadas. Además, los permisos que usa el sistema llevan la marca "Del sistema": no se pueden deshabilitar ni eliminar, y no se les pueden quitar sus acciones.',
                    'pasos' => [
                        'En Seguridad › Roles, abra "Permisos del rol" del rol del usuario y revise que PAGOS tenga marcadas sus acciones.',
                        'El usuario solo tiene que recargar la página: Pagos ya aparece en su menú.',
                        'Para que un rol no entre a un módulo, desmarque sus acciones en "Permisos del rol". Ya no hace falta deshabilitar el permiso.',
                    ],
                    'ruta' => 'roles.index',
                    'permiso' => 'rol_indice',
                ],
                [
                    'titulo' => 'Reglas de pago sin fecha de fin',
                    'modulo' => 'Nueva inscripción',
                    'descripcion' => 'Antes, si una regla de pago no tenía "Vigente hasta", el asistente la ofrecía en el primer paso, pero al registrar la inscripción salía el aviso "La regla de pago seleccionada ya no se encuentra vigente para esta inscripción" y no se podía terminar. Ahora una regla sin fecha de fin sigue vigente mientras esté habilitada. Además, si la modalidad de pago elegida es solo para otra modalidad de admisión, el aviso lo dice y pide volver al primer paso.',
                    'pasos' => [
                        'Si una inscripción no se pudo registrar por ese aviso, hágala de nuevo: el pago del postulante sigue libre.',
                        'Si una regla de pago debe terminar en una fecha, póngala en "Vigente hasta" en Configuración académica › Reglas de pago.',
                    ],
                    'ruta' => 'inscripciones.crear',
                    'permiso' => 'inscripcion_crear',
                ],
                [
                    'titulo' => 'La foto ya no se ve estirada en la revisión',
                    'modulo' => 'Nueva inscripción',
                    'descripcion' => 'En la revisión del último paso, la foto del postulante se veía angosta y alargada cuando los datos ocupaban varias líneas. Ahora conserva su proporción, como en la tarjeta del postulante. Solo era la vista: la foto guardada no cambió.',
                    'ruta' => 'inscripciones.crear',
                    'permiso' => 'inscripcion_crear',
                ],
            ],
        ],
        [
            'version' => '1.8',
            'fecha' => '2026-12-04',
            'titulo' => 'Sedes, filiales y convenios',
            'resumen' => 'Ahora cada sede o filial tiene sus aulas, sus turnos y su número de registro. Además: convenios con municipalidades, listas de estudiantes en Excel, la modalidad de pago al verificar el carnet y la opción de eliminar pagos subidos por error.',
            'cambios' => [
                [
                    'titulo' => 'Cada aula pertenece a una sede',
                    'modulo' => 'Mantenedores',
                    'descripcion' => 'Ahora cada aula tiene su sede o filial. Las aulas que ya existían pasaron a la sede central.',
                    'pasos' => [
                        'Al crear o editar un aula en Mantenedores > Aulas, elija su sede.',
                        'Para ver solo las aulas de una sede, use el filtro de sede de la lista.',
                    ],
                    'ruta' => 'mantenedor-aulas.index',
                    'permiso' => 'aula_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8/aulas-por-sede.webp',
                        'descripcion' => 'Formulario "Nueva aula" con la lista de sedes abierta.',
                        'marcas' => [
                            ['paso' => 1, 'x' => 6.9, 'y' => 27.4],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Turnos por sede o filial',
                    'modulo' => 'Configuración académica',
                    'descripcion' => 'Ahora cada sede ofrece solo los turnos donde tiene aulas en el proceso. Si una filial solo tiene aulas en la mañana, sus alumnos solo se inscriben en la mañana. El aula se asigna entre las de su sede.',
                    'pasos' => [
                        'En Oferta del proceso vea, por sede, los turnos que atiende con sus aulas y cupos.',
                        'Para abrir un turno en una sede, asígnele aulas en Aulas por proceso.',
                        'Para cerrar un turno en una sede, deshabilite sus aulas en ese turno.',
                    ],
                    'ruta' => 'ofertas.index',
                    'permiso' => 'oferta_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8/turnos-por-sede.webp',
                        'descripcion' => 'Oferta del proceso: turnos de cada sede con sus aulas y cupos.',
                        'marcas' => [
                            ['paso' => 1, 'x' => 5.8, 'y' => 7.9],
                            ['paso' => 2, 'x' => 10.8, 'y' => 90.8],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Número de registro de cada sede',
                    'modulo' => 'Inscripciones',
                    'descripcion' => 'Ahora el N° de registro lleva el número de la sede, y cada sede tiene su propio correlativo. Por ejemplo, 262010001 es del 2026-II, de la sede 01 y el primero. Las inscripciones ya registradas conservan su número.',
                    'pasos' => [
                        'En Mantenedores > Sedes, la columna "N° reg." muestra el número de cada sede (01, 02…).',
                        'Al registrar una inscripción, el número se arma solo con la sede elegida.',
                    ],
                    'ruta' => 'sedes.index',
                    'permiso' => 'sede_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8/numero-de-registro.webp',
                        'descripcion' => 'Lista de sedes con la columna "N° reg.".',
                        'marcas' => [
                            ['paso' => 1, 'x' => 13.2, 'y' => 19.5],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Modalidad de pago y monto al verificar el carnet',
                    'modulo' => 'Carnet',
                    'descripcion' => 'Ahora, al leer el QR del carnet, la página de verificación muestra también la modalidad de pago y el monto pagado.',
                    'pasos' => [
                        'Lea el QR del carnet con la cámara del celular.',
                        'Revise la modalidad de pago (por ejemplo, CUOTA ÚNICA o CONVENIO) y el monto pagado.',
                    ],
                    'ruta' => 'inscripciones.index',
                    'permiso' => 'inscripcion_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8/verificacion-del-carnet.webp',
                        'descripcion' => 'Página de verificación de un carnet válido, con datos de prueba.',
                        'marcas' => [
                            ['paso' => 2, 'x' => 3.0, 'y' => 82.8],
                            ['paso' => 2, 'x' => 3.0, 'y' => 92.5],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Lista de aulas en Excel',
                    'modulo' => 'Configuración académica',
                    'descripcion' => 'Ahora la lista de estudiantes de un aula o de un turno se descarga en Excel, no en PDF: una hoja por aula, lista para imprimir.',
                    'pasos' => [
                        'En Aulas por proceso, abra el menú del aula (los tres puntos) y elija "Lista de estudiantes (Excel)".',
                        'Para todas las aulas de un turno, en Mantenedores > Turnos elija "Lista de estudiantes por aula (Excel)".',
                    ],
                    'ruta' => 'aulas.index',
                    'permiso' => 'aula_proceso_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8/lista-de-aulas-en-excel.webp',
                        'descripcion' => 'Menú de un aula en Aulas por proceso.',
                        'marcas' => [
                            ['paso' => 1, 'x' => 58.4, 'y' => 85.3],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Convenios con municipalidades',
                    'modulo' => 'Configuración académica',
                    'descripcion' => 'Ahora puede registrar los convenios con municipalidades. Cada municipalidad es una sede de tipo Convenio, con sus aulas y sus carreras (solo ordinario). En cada proceso se registra su convenio: el N°, el cupo y, si son distintas, las fechas.',
                    'pasos' => [
                        'En Mantenedores > Sedes, cree la municipalidad con el tipo "Convenio". Se hace una sola vez y sirve para todos los años.',
                        'Prepárela como cualquier sede: sus aulas en Aulas por proceso y sus carreras en Oferta del proceso, en la modalidad ordinario.',
                        'En Configuración académica > Convenios, elija el proceso y pulse "Nuevo convenio": municipalidad, N° de convenio y cupo (100 por defecto).',
                        'La columna "Inscritos / cupo" muestra cuántos alumnos van. Si firman una adenda, edite el convenio y aumente el cupo.',
                    ],
                    'ruta' => 'convenios.index',
                    'permiso' => 'convenio_indice',
                    'captura' => [
                        'imagen' => 'novedades/1.8/convenios.webp',
                        'descripcion' => 'Convenios del proceso 2026-I.',
                        'marcas' => [
                            ['paso' => 3, 'x' => 79.8, 'y' => 15.8],
                            ['paso' => 4, 'x' => 37.6, 'y' => 60.9],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Inscripción por convenio',
                    'modulo' => 'Nueva inscripción',
                    'descripcion' => 'Ahora los alumnos de un convenio se inscriben sin pagar: paga la municipalidad. Solo pueden elegir la modalidad ordinario y el sistema no deja pasar el cupo. La ficha y el carnet indican el convenio. El portal no muestra los convenios.',
                    'pasos' => [
                        'En Nueva inscripción, en el paso 1 elija "Por convenio".',
                        'Escriba el DNI del alumno y elija el convenio.',
                        'Si presentó los requisitos (certificado de estudios de 4.° y 5.° y constancia de morador), marque la casilla: la inscripción queda APTA.',
                        'Si aún no los presenta, queda NO APTA y EN REVISIÓN. Cuando los traiga, apruebe la revisión en el detalle de la inscripción.',
                        'En el paso 3 la sede ya está fija: elija la carrera y el turno.',
                    ],
                    'ruta' => 'inscripciones.crear',
                    'permiso' => 'inscripcion_crear',
                    'captura' => [
                        'imagen' => 'novedades/1.8/inscripcion-por-convenio.webp',
                        'descripcion' => 'Paso 1 de Nueva inscripción con la opción "Por convenio".',
                        'marcas' => [
                            ['paso' => 1, 'x' => 3.6, 'y' => 22.8],
                            ['paso' => 2, 'x' => 2.0, 'y' => 57.9],
                            ['paso' => 2, 'x' => 50.0, 'y' => 57.9],
                            ['paso' => 3, 'x' => 2.0, 'y' => 74.1],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Lista de estudiantes en Reportes',
                    'modulo' => 'Reportes',
                    'descripcion' => 'Ahora el reporte de inscripciones descarga una lista de estudiantes en Excel con los filtros elegidos, ordenada por apellidos y con una hoja por sede. Con un convenio y el estado APTO sale la lista para entregar a la municipalidad.',
                    'pasos' => [
                        'En Reportes de inscripciones, elija el proceso, la sede o el convenio y el estado.',
                        'Pulse "Lista de estudiantes" para descargar el Excel.',
                    ],
                    'ruta' => 'reportes.inscripciones.index',
                    'permiso' => 'reporte_inscripcion_exportar_excel',
                    'captura' => [
                        'imagen' => 'novedades/1.8/lista-de-estudiantes.webp',
                        'descripcion' => 'Filtros del reporte con un convenio y el estado APTO.',
                        'marcas' => [
                            ['paso' => 1, 'x' => 44.2, 'y' => 22.1],
                            ['paso' => 2, 'x' => 60.4, 'y' => 67.9],
                        ],
                    ],
                ],
                [
                    'titulo' => 'Eliminar pagos subidos por error',
                    'modulo' => 'Pagos',
                    'descripcion' => 'Ahora puede eliminar un archivo TXT del banco subido por error, con todos sus pagos, si ninguno se usó en una inscripción. También puede eliminar uno por uno los pagos LIBRES, del TXT o registrados a mano. Los pagos REGISTRADOS (ya usados en una inscripción) no se eliminan.',
                    'pasos' => [
                        'En Pagos, pulse "Importaciones TXT".',
                        'Abra el menú del archivo subido por error y elija "Eliminar lote". Se eliminan el archivo y sus pagos; después puede volver a importar el TXT.',
                        'Para quitar un solo pago LIBRE, en Pagos abra su menú y elija "Eliminar".',
                    ],
                    'ruta' => 'pagos.importaciones',
                    'permiso' => 'pago_eliminar',
                    'captura' => [
                        'imagen' => 'novedades/1.8/eliminar-lote.webp',
                        'descripcion' => 'Menú de un archivo TXT en Importaciones con la opción "Eliminar lote".',
                        'marcas' => [
                            ['paso' => 2, 'x' => 92.5, 'y' => 33.5],
                            ['paso' => 2, 'x' => 77.0, 'y' => 85.7],
                        ],
                    ],
                ],
            ],
        ],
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
