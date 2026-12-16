/**
 * CEPRE UNU · Receptor de la sincronización con el Drive.
 *
 * El sistema (cada 10 minutos, php artisan cepre:sincronizar-drive o el botón "Drive" del
 * listado de inscripciones) envía los datos del proceso y este script los escribe dentro de
 * la carpeta PROCESOS (CARPETA_ID), con la estructura que ya usa el CEPRE:
 *
 *   PROCESOS/
 *   └── 2027-III/
 *       └── MATRÍCULA/
 *           ├── DATA_2027-III/DATA CEPRE-UNU 2027-III   pestaña DATA
 *           ├── FOTOS_2027-III/{DNI}.jpg
 *           └── PAGOS_2027-III/PAGOS 2027-III           pestaña PAGOS
 *
 * Las carpetas y las hojas que falten se crean solas; las que ya existen se reutilizan (mismo
 * archivo y mismo enlace, así el buscador de estudiantes sigue funcionando). Las demás carpetas
 * (ASISTENCIA, CONVENIOS...) no se tocan.
 *
 * Hoja DATA: el sistema escribe sus columnas buscándolas por el nombre del encabezado. La fila
 * de cada alumno se reconoce por su DNI y conserva las columnas que el sistema no llena
 * (EST_ASIST y cualquier otra que se agregue). Para los alumnos nuevos se completan:
 *   - FOTO: el enlace de su foto en FOTOS_{proceso};
 *   - URL_ASIST: el enlace del formulario de asistencia con su DNI. Se arma como el de los
 *     alumnos que ya lo tienen. En un proceso nuevo queda vacío hasta que el CEPRE escriba
 *     a mano el del primer alumno; desde la siguiente sincronización se completan los demás;
 *   - URL_QR: el QR de ese enlace.
 * Las filas de alumnos que ya no están en el sistema (por ejemplo, anulados) se quitan.
 *
 * Documento corregido: si en el sistema se corrige el DNI de un alumno, el sistema envía el
 * anterior y el nuevo ("renombrar"). Su fila pasa al DNI nuevo con su asistencia (el final de
 * URL_ASIST y de URL_QR también cambia) y su foto {DNI}.jpg se renombra.
 *
 * Vista previa (php artisan cepre:sincronizar-drive --vista-previa): lee las hojas y la
 * carpeta de fotos sin crear ni escribir nada y devuelve qué cambiaría.
 *
 * Instalación paso a paso: CONFIGURACION_DRIVE_CEPRE.md (en la carpeta del sistema).
 *   1. En https://script.google.com cree un proyecto con la cuenta de CEPRE UNU virtual
 *      y pegue este archivo completo.
 *   2. Complete TOKEN (la misma clave que DRIVE_SYNC_TOKEN del .env) y CARPETA_ID
 *      (el identificador de la carpeta PROCESOS, que aparece en su URL después de /folders/).
 *   3. Implementar > Nueva implementación > Aplicación web.
 *      Ejecutar como: Yo. Quién tiene acceso: Cualquier usuario.
 *   4. Copie la URL de la aplicación web (termina en /exec) en DRIVE_SYNC_URL del .env.
 * Cada vez que cambie este código, use Implementar > Gestionar implementaciones > Editar
 * > Nueva versión, para que la URL siga siendo la misma.
 */

/** Clave compartida con el sistema (DRIVE_SYNC_TOKEN). Use una larga y difícil de adivinar. */
const TOKEN = 'CAMBIE-ESTA-CLAVE';

/** Carpeta PROCESOS del Drive (la que contiene 2027-III, 2028-I...). Vacío = Mi unidad. */
const CARPETA_ID = '';

/** Inicio del enlace del QR; si la hoja ya tiene QR, se usa el mismo formato que ellos. */
const ENLACE_QR = 'https://quickchart.io/qr?size=200x200&text=';

/** Inicio del enlace directo a una imagen del Drive (columna FOTO). */
const ENLACE_FOTO = 'https://lh3.googleusercontent.com/d/';

/** Marca, en la descripción de cada foto subida por el sistema, de la versión de la foto. */
const PREFIJO_HUELLA = 'cepre:';

function doPost(e) {
  let datos;

  try {
    datos = JSON.parse(e.postData.contents);
  } catch (error) {
    return responder({ ok: false, error: 'el contenido enviado no es JSON' });
  }

  if (!datos || datos.token !== TOKEN) {
    return responder({ ok: false, error: 'clave incorrecta (revise DRIVE_SYNC_TOKEN)' });
  }

  const bloqueo = LockService.getScriptLock();

  if (!bloqueo.tryLock(60000)) {
    return responder({ ok: false, error: 'hay otra sincronización en curso' });
  }

  try {
    const raiz = CARPETA_ID ? DriveApp.getFolderById(CARPETA_ID) : DriveApp.getRootFolder();

    switch (datos.accion || 'hojas') {
      case 'fotos-faltantes': {
        const carpeta = carpetaRuta(raiz, datos.ruta);
        renombrarFotos(carpeta, datos.renombrar || []);

        return responder({ ok: true, faltan: fotosFaltantes(carpeta, datos.fotos || []) });
      }
      case 'fotos':
        return responder({ ok: true, subidas: subirFotos(carpetaRuta(raiz, datos.ruta), datos.fotos || []) });
      case 'vista-previa':
        return responder(Object.assign({ ok: true, proceso: datos.proceso }, vistaPrevia(raiz, datos)));
      case 'hojas':
        return responder({
          ok: true,
          proceso: datos.proceso,
          hojas: (datos.hojas || []).map(function (hoja) {
            return escribirHoja(hoja, raiz);
          }),
        });
      default:
        return responder({ ok: false, error: 'acción desconocida: ' + datos.accion });
    }
  } catch (error) {
    return responder({ ok: false, error: String(error && error.message ? error.message : error) });
  } finally {
    bloqueo.releaseLock();
  }
}

/** Para probar la URL en el navegador: debe mostrar {"ok":true,...}. */
function doGet() {
  return responder({ ok: true, mensaje: 'Receptor CEPRE UNU activo' });
}

/** Escribe una hoja (DATA o PAGOS) en su carpeta y devuelve cuántas filas quedaron. */
function escribirHoja(hoja, raiz) {
  const carpeta = carpetaRuta(raiz, hoja.ruta);
  const libro = buscarOCrearLibro(hoja.archivo, hoja.pestana, carpeta);
  const pestana = libro.getSheetByName(hoja.pestana) || libro.insertSheet(hoja.pestana);
  const filasHoja = pestana.getLastRow();
  const columnasHoja = pestana.getLastColumn();
  const leido = filasHoja > 0 && columnasHoja > 0 ? pestana.getRange(1, 1, filasHoja, columnasHoja).getValues() : [];
  const actual = renombrarFilas(leido, hoja).actual;
  const fotos = hoja.foto ? mapaDeFotos(carpetaRuta(raiz, hoja.foto.ruta)) : {};
  const resultado = combinarHoja(actual, hoja, fotos);
  const ancho = resultado.encabezados.length;

  if (resultado.encabezadosCambiaron) {
    pestana.getRange(1, 1, 1, ancho).setValues([resultado.encabezados]).setFontWeight('bold');
    pestana.setFrozenRows(1);
  }

  if (filasHoja > 1) {
    pestana.getRange(2, 1, filasHoja - 1, Math.max(ancho, columnasHoja)).clearContent();
  }

  // Formatos antes de escribir: texto para no perder ceros a la izquierda (DNI, ubigeo).
  resultado.formatos.forEach(function (formato) {
    pestana.getRange(2, formato.columna, Math.max(resultado.filas.length, 1), 1).setNumberFormat(formato.formato);
  });

  if (resultado.filas.length > 0) {
    pestana.getRange(2, 1, resultado.filas.length, ancho).setValues(resultado.filas);
  }

  return { archivo: hoja.archivo, carpeta: carpeta.getName(), filas: resultado.filas.length, url: libro.getUrl() };
}

/**
 * Arma la hoja a escribir a partir de la actual (actual[0] son los encabezados) y de los
 * datos del sistema. No usa servicios de Google, para poder probarla aparte.
 *
 * @return {{encabezados: string[], anchoAnterior: number, encabezadosCambiaron: boolean, filas: Array[], formatos: {columna: number, formato: string}[]}}
 */
function combinarHoja(actual, hoja, fotos) {
  const encabezados = actual.length > 0 ? actual[0].map(texto) : [];

  while (encabezados.length > 0 && encabezados[encabezados.length - 1] === '') {
    encabezados.pop();
  }

  const anchoAnterior = encabezados.length;
  const indice = {};

  encabezados.forEach(function (encabezado, posicion) {
    const nombre = normalizar(encabezado);

    if (nombre !== '' && !(nombre in indice)) {
      indice[nombre] = posicion;
    }
  });

  const asegurar = function (encabezado) {
    const nombre = normalizar(encabezado);

    if (!(nombre in indice)) {
      indice[nombre] = encabezados.length;
      encabezados.push(encabezado);
    }

    return indice[nombre];
  };
  const propias = hoja.encabezados.map(asegurar);
  (hoja.conservar || []).forEach(asegurar);

  const ancho = encabezados.length;
  const vacia = function (fila) {
    const copia = (fila || []).slice(0, ancho);

    while (copia.length < ancho) {
      copia.push('');
    }

    return copia;
  };
  const anteriores = actual.slice(1).map(vacia);
  const columnaClave = hoja.clave ? indice[normalizar(hoja.clave)] : undefined;
  const posicionClave = hoja.clave ? hoja.encabezados.indexOf(hoja.clave) : -1;
  const porClave = {};

  if (columnaClave !== undefined) {
    anteriores.forEach(function (fila) {
      const clave = llaveDe(fila[columnaClave]);

      if (clave !== '' && !(clave in porClave)) {
        porClave[clave] = fila;
      }
    });
  }

  const columnaFoto = hoja.foto ? indice[normalizar(hoja.foto.columna)] : undefined;
  const columnaAsistencia = hoja.enlaces ? indice[normalizar(hoja.enlaces.asistencia)] : undefined;
  const columnaQr = hoja.enlaces ? indice[normalizar(hoja.enlaces.qr)] : undefined;
  const plantilla = plantillaDeEnlaces(anteriores, columnaClave, columnaAsistencia, columnaQr);

  const filas = hoja.filas.map(function (datos) {
    const clave = posicionClave >= 0 ? llaveDe(datos[posicionClave]) : '';
    const fila = clave !== '' && porClave[clave] ? porClave[clave].slice() : vacia([]);

    propias.forEach(function (columna, posicion) {
      fila[columna] = datos[posicion] === null || datos[posicion] === undefined ? '' : datos[posicion];
    });

    const documento = columnaClave !== undefined ? texto(fila[columnaClave]) : '';

    if (columnaFoto !== undefined && documento !== '' && fotos[documento + '.jpg']) {
      fila[columnaFoto] = ENLACE_FOTO + fotos[documento + '.jpg'];
    }

    if (columnaAsistencia !== undefined && documento !== '' && texto(fila[columnaAsistencia]) === '' && plantilla.asistencia) {
      fila[columnaAsistencia] = plantilla.asistencia + documento;
    }

    if (columnaQr !== undefined && texto(fila[columnaQr]) === '' && columnaAsistencia !== undefined && texto(fila[columnaAsistencia]) !== '') {
      fila[columnaQr] = plantilla.qr + encodeURIComponent(texto(fila[columnaAsistencia]));
    }

    return fila;
  });

  return {
    encabezados: encabezados,
    anchoAnterior: anchoAnterior,
    encabezadosCambiaron: anchoAnterior === 0 || encabezados.length !== anchoAnterior,
    filas: filas,
    formatos: (hoja.formatos || [])
      .map(function (formato, posicion) {
        return { columna: propias[posicion] + 1, formato: formato };
      })
      .filter(function (formato) {
        return formato.formato;
      }),
  };
}

/**
 * Lo que haría la sincronización, sin crear ni escribir nada: las fotos por subir y, para
 * cada hoja, las filas nuevas y las que se quitarían y cuántas celdas cambiarían.
 */
function vistaPrevia(raiz, datos) {
  const fotos = datos.fotos || {};
  const renombrar = fotos.renombrar || [];
  const carpetaFotos = buscarRuta(raiz, fotos.ruta);
  const faltan = carpetaFotos
    ? fotosFaltantes(carpetaFotos, fotos.fotos || [], renombrar)
    : (fotos.fotos || []).map(function (foto) {
        return foto.nombre;
      });

  return {
    fotos: faltan,
    hojas: (datos.hojas || []).map(function (hoja) {
      const carpeta = buscarRuta(raiz, hoja.ruta);
      const libro = carpeta ? buscarLibro(hoja.archivo, carpeta) : null;
      const pestana = libro ? libro.getSheetByName(hoja.pestana) : null;
      let leido = [];
      let mostrado = [];

      if (pestana && pestana.getLastRow() > 0 && pestana.getLastColumn() > 0) {
        const rango = pestana.getRange(1, 1, pestana.getLastRow(), pestana.getLastColumn());
        leido = rango.getValues();
        mostrado = rango.getDisplayValues();
      }

      const renombre = renombrarFilas(leido, hoja);
      const actual = renombre.actual;
      const mapa = {};

      if (hoja.foto) {
        const carpetaFotosHoja = buscarRuta(raiz, hoja.foto.ruta);
        Object.assign(mapa, carpetaFotosHoja ? mapaDeFotos(carpetaFotosHoja, renombrar) : {});
        faltan.forEach(function (nombre) {
          mapa[nombre] = '(foto por subir)';
        });
      }

      return Object.assign(
        { archivo: hoja.archivo, existe: !!pestana, renombradas: renombre.renombradas },
        compararHoja(actual, mostrado, combinarHoja(actual, hoja, mapa), hoja),
      );
    }),
  };
}

/**
 * Compara la hoja actual (valores y lo que se ve en cada celda) con la que quedaría. Una
 * celda cambia si su nuevo valor no es igual ni al guardado ni al que se ve (así una fecha
 * o un número con formato no cuentan como cambio). No usa servicios de Google.
 */
function compararHoja(actual, mostrado, resultado, hoja) {
  const encabezados = resultado.encabezados;
  const anteriores = actual.slice(1);
  const vistos = mostrado.slice(1);
  const conDatos = function (fila) {
    return (fila || []).some(function (valor) {
      return texto(valor) !== '';
    });
  };
  const posicion = function (encabezado) {
    const nombre = normalizar(encabezado);

    for (let indice = 0; indice < encabezados.length; indice++) {
      if (normalizar(encabezados[indice]) === nombre) {
        return indice;
      }
    }

    return -1;
  };
  const columnasNombre = (hoja.nombre || []).map(posicion);
  const nombre = function (fila) {
    return columnasNombre
      .map(function (columna) {
        return columna >= 0 ? texto(fila[columna]) : '';
      })
      .filter(function (parte) {
        return parte !== '';
      })
      .join(' ');
  };
  const resumen = {
    filasAntes: anteriores.filter(conDatos).length,
    filasDespues: resultado.filas.length,
    nuevas: [],
    quitadas: [],
    columnas: [],
    columnasNuevas: actual.length > 0 ? encabezados.slice(resultado.anchoAnterior) : [],
    ordenCambia: false,
    comparaFilas: false,
  };
  const columnaClave = hoja.clave ? posicion(hoja.clave) : -1;

  if (columnaClave < 0) {
    return resumen;
  }

  resumen.comparaFilas = true;
  const enLaNueva = {};
  resultado.filas.forEach(function (fila) {
    enLaNueva[llaveDe(fila[columnaClave])] = true;
  });

  // Como en combinarHoja, cada DNI toma su primera fila; las repetidas y las sin DNI se quitan.
  const usadas = {};
  const ordenAnterior = [];
  anteriores.forEach(function (fila, indice) {
    if (!conDatos(fila)) {
      return;
    }

    const clave = llaveDe(fila[columnaClave]);

    if (clave === '' || clave in usadas || !enLaNueva[clave]) {
      resumen.quitadas.push({ clave: texto(fila[columnaClave]), nombre: nombre(fila) });

      return;
    }

    usadas[clave] = indice;
    ordenAnterior.push(clave);
  });

  const cambios = encabezados.map(function () {
    return { cambian: 0, seVacian: 0 };
  });
  const ordenNuevo = [];
  resultado.filas.forEach(function (fila) {
    const clave = llaveDe(fila[columnaClave]);

    if (!(clave in usadas)) {
      resumen.nuevas.push({ clave: texto(fila[columnaClave]), nombre: nombre(fila) });

      return;
    }

    ordenNuevo.push(clave);
    const anterior = anteriores[usadas[clave]];
    const visto = vistos[usadas[clave]] || [];

    fila.forEach(function (valor, columna) {
      const nuevo = texto(valor);
      const antes = columna < resultado.anchoAnterior ? texto(anterior[columna]) : '';
      const seVe = columna < resultado.anchoAnterior ? texto(visto[columna]) : '';

      if (nuevo === antes || nuevo === seVe) {
        return;
      }

      cambios[columna].cambian++;

      if (nuevo === '') {
        cambios[columna].seVacian++;
      }
    });
  });

  resumen.columnas = encabezados
    .map(function (encabezado, columna) {
      return { columna: encabezado, cambian: cambios[columna].cambian, seVacian: cambios[columna].seVacian };
    })
    .filter(function (columna) {
      return columna.cambian > 0;
    });
  resumen.ordenCambia = ordenAnterior.join('|') !== ordenNuevo.join('|');

  return resumen;
}

/**
 * Inicio de los enlaces de asistencia y del QR, tomado de un alumno que ya los tenga: su
 * URL_ASIST termina en su DNI y su URL_QR termina en esa URL codificada. Si ningún alumno
 * tiene URL_ASIST (proceso nuevo), no hay enlace de asistencia y esas columnas quedan vacías.
 */
function plantillaDeEnlaces(filas, columnaClave, columnaAsistencia, columnaQr) {
  let asistencia = '';
  let qr = '';

  if (columnaClave !== undefined && columnaAsistencia !== undefined) {
    filas.forEach(function (fila) {
      const documento = texto(fila[columnaClave]);
      const enlace = texto(fila[columnaAsistencia]);
      const codigo = columnaQr !== undefined ? texto(fila[columnaQr]) : '';
      const codificado = encodeURIComponent(enlace);

      if (!asistencia && documento && enlace.length > documento.length && enlace.slice(-documento.length) === documento) {
        asistencia = enlace.slice(0, -documento.length);
      }

      if (!qr && enlace && codigo.length > codificado.length && codigo.slice(-codificado.length) === codificado) {
        qr = codigo.slice(0, -codificado.length);
      }
    });
  }

  return { asistencia: asistencia, qr: qr || ENLACE_QR };
}

/**
 * Nombres de las fotos que hay que subir: las que faltan y las del sistema que cambiaron.
 * Con renombrar (vista previa) cuenta las fotos de los documentos corregidos como ya renombradas.
 */
function fotosFaltantes(carpeta, fotos, renombrar) {
  const existentes = conRenombres(archivosPorNombre(carpeta), renombrar || []);

  return fotos
    .filter(function (foto) {
      const archivo = existentes[foto.nombre];

      if (!archivo) {
        return true;
      }

      // Las fotos que el CEPRE subió a mano (sin marca) se respetan.
      const descripcion = archivo.getDescription() || '';

      return descripcion.indexOf(PREFIJO_HUELLA) === 0 && descripcion !== PREFIJO_HUELLA + foto.huella;
    })
    .map(function (foto) {
      return foto.nombre;
    });
}

/** Sube las fotos (en base64); si había una versión anterior del sistema, la manda a la papelera. */
function subirFotos(carpeta, fotos) {
  const existentes = archivosPorNombre(carpeta);
  let subidas = 0;

  fotos.forEach(function (foto) {
    const anterior = existentes[foto.nombre];

    if (anterior && (anterior.getDescription() || '').indexOf(PREFIJO_HUELLA) !== 0) {
      return;
    }

    const contenido = Utilities.newBlob(Utilities.base64Decode(foto.contenido), foto.tipo || 'image/jpeg', foto.nombre);
    const archivo = carpeta.createFile(contenido);
    archivo.setDescription(PREFIJO_HUELLA + foto.huella);

    try {
      // Para que el enlace de la columna FOTO se vea en el buscador sin iniciar sesión.
      archivo.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
    } catch (error) {
      // Si la cuenta no permite compartir con enlace, la foto queda con el acceso de la carpeta.
    }

    if (anterior) {
      anterior.setTrashed(true);
    }

    subidas++;
  });

  return subidas;
}

/** Nombre de cada foto de la carpeta => identificador, para la columna FOTO. */
function mapaDeFotos(carpeta, renombrar) {
  const existentes = conRenombres(archivosPorNombre(carpeta), renombrar || []);
  const mapa = {};

  Object.keys(existentes).forEach(function (nombre) {
    mapa[nombre] = existentes[nombre].getId();
  });

  return mapa;
}

/**
 * Renombra {DNI anterior}.jpg a {DNI nuevo}.jpg en las fotos de los alumnos con el documento
 * corregido (también las que subió el CEPRE a mano). Si ya hay una foto con el DNI nuevo,
 * no se toca nada.
 */
function renombrarFotos(carpeta, renombrar) {
  if (renombrar.length === 0) {
    return 0;
  }

  const existentes = archivosPorNombre(carpeta);
  let renombradas = 0;

  renombrar.forEach(function (cambio) {
    const antes = texto(cambio.antes) + '.jpg';
    const despues = texto(cambio.despues) + '.jpg';

    if (antes === despues || !existentes[antes] || existentes[despues]) {
      return;
    }

    existentes[antes].setName(despues);
    existentes[despues] = existentes[antes];
    delete existentes[antes];
    renombradas++;
  });

  return renombradas;
}

/** Copia del mapa nombre => archivo como quedaría después de renombrarFotos. No usa servicios de Google. */
function conRenombres(existentes, renombrar) {
  const copia = Object.assign({}, existentes);

  renombrar.forEach(function (cambio) {
    const antes = texto(cambio.antes) + '.jpg';
    const despues = texto(cambio.despues) + '.jpg';

    if (antes !== despues && copia[antes] && !copia[despues]) {
      copia[despues] = copia[antes];
      delete copia[antes];
    }
  });

  return copia;
}

/**
 * Pasa la fila de cada alumno con el documento corregido al DNI nuevo, para que conserve su
 * asistencia; el final de URL_ASIST (el DNI) y el de URL_QR (esa URL) también cambian. No se
 * toca si el DNI anterior no está en la hoja o si el nuevo ya tiene fila. Devuelve una copia
 * de la hoja (actual[0] son los encabezados) y las filas que cambiaron. No usa servicios de Google.
 *
 * @return {{actual: Array[], renombradas: {antes: string, despues: string, nombre: string}[]}}
 */
function renombrarFilas(actual, hoja) {
  const renombrar = hoja.renombrar || [];

  if (actual.length < 2 || renombrar.length === 0 || !hoja.clave) {
    return { actual: actual, renombradas: [] };
  }

  const encabezados = actual[0].map(normalizar);
  const columna = function (nombre) {
    return nombre ? encabezados.indexOf(normalizar(nombre)) : -1;
  };
  const columnaClave = columna(hoja.clave);

  if (columnaClave < 0) {
    return { actual: actual, renombradas: [] };
  }

  const columnaAsistencia = hoja.enlaces ? columna(hoja.enlaces.asistencia) : -1;
  const columnaQr = hoja.enlaces ? columna(hoja.enlaces.qr) : -1;
  const columnasNombre = (hoja.nombre || []).map(columna);
  const filas = actual.map(function (fila) {
    return fila.slice();
  });
  const presentes = {};
  const renombradas = [];

  filas.slice(1).forEach(function (fila) {
    presentes[llaveDe(fila[columnaClave])] = true;
  });

  renombrar.forEach(function (cambio) {
    const antes = llaveDe(cambio.antes);
    const despues = llaveDe(cambio.despues);

    if (antes === '' || despues === '' || antes === despues || !presentes[antes] || presentes[despues]) {
      return;
    }

    const fila = filas.slice(1).find(function (candidata) {
      return llaveDe(candidata[columnaClave]) === antes;
    });
    const documento = texto(cambio.despues);
    fila[columnaClave] = documento;

    if (columnaAsistencia >= 0) {
      const enlace = texto(fila[columnaAsistencia]);
      // El enlace termina en el DNI como estaba en la hoja (con o sin ceros a la izquierda).
      const anterior = [texto(cambio.antes), antes].find(function (dni) {
        return enlace.length > dni.length && enlace.slice(-dni.length) === dni;
      });

      if (anterior) {
        const nuevo = enlace.slice(0, -anterior.length) + documento;
        fila[columnaAsistencia] = nuevo;

        if (columnaQr >= 0) {
          const qr = texto(fila[columnaQr]);
          const codificado = encodeURIComponent(enlace);

          if (qr.length > codificado.length && qr.slice(-codificado.length) === codificado) {
            fila[columnaQr] = qr.slice(0, -codificado.length) + encodeURIComponent(nuevo);
          }
        }
      }
    }

    presentes[antes] = false;
    presentes[despues] = true;
    renombradas.push({
      antes: texto(cambio.antes),
      despues: documento,
      nombre: columnasNombre
        .map(function (posicion) {
          return posicion >= 0 ? texto(fila[posicion]) : '';
        })
        .filter(function (parte) {
          return parte !== '';
        })
        .join(' '),
    });
  });

  return { actual: filas, renombradas: renombradas };
}

function archivosPorNombre(carpeta) {
  const archivos = carpeta.searchFiles('trashed = false');
  const porNombre = {};

  while (archivos.hasNext()) {
    const archivo = archivos.next();

    if (!(archivo.getName() in porNombre)) {
      porNombre[archivo.getName()] = archivo;
    }
  }

  return porNombre;
}

/** Recorre (y crea si faltan) las subcarpetas de la ruta, por ejemplo ["2027-III", "MATRÍCULA", "DATA_2027-III"]. */
function carpetaRuta(raiz, ruta) {
  return (ruta || []).reduce(function (carpeta, nombre) {
    const existentes = carpeta.getFoldersByName(String(nombre));

    return existentes.hasNext() ? existentes.next() : carpeta.createFolder(String(nombre));
  }, raiz);
}

/** Como carpetaRuta, pero sin crear nada: null si falta alguna carpeta. */
function buscarRuta(raiz, ruta) {
  let carpeta = raiz;

  for (let indice = 0; indice < (ruta || []).length; indice++) {
    const existentes = carpeta.getFoldersByName(String(ruta[indice]));

    if (!existentes.hasNext()) {
      return null;
    }

    carpeta = existentes.next();
  }

  return carpeta;
}

/** La hoja de cálculo con ese nombre en la carpeta, o null si no existe. */
function buscarLibro(nombre, carpeta) {
  const archivos = carpeta.getFilesByName(nombre);

  while (archivos.hasNext()) {
    const archivo = archivos.next();

    if (archivo.getMimeType() === MimeType.GOOGLE_SHEETS && !archivo.isTrashed()) {
      return SpreadsheetApp.openById(archivo.getId());
    }
  }

  return null;
}

/** Busca la hoja de cálculo en su carpeta; si no existe, la crea con la pestaña indicada. */
function buscarOCrearLibro(nombre, pestana, carpeta) {
  const existente = buscarLibro(nombre, carpeta);

  if (existente) {
    return existente;
  }

  const libro = SpreadsheetApp.create(nombre);
  libro.getSheets()[0].setName(pestana);
  DriveApp.getFileById(libro.getId()).moveTo(carpeta);

  return libro;
}

/** Encabezado comparable: sin espacios de más y en mayúsculas. */
function normalizar(valor) {
  return texto(valor).toUpperCase().replace(/\s+/g, ' ');
}

/** DNI comparable: sin ceros a la izquierda (la hoja puede guardarlo como número). */
function llaveDe(valor) {
  return texto(valor).replace(/^0+(?=\d)/, '');
}

function texto(valor) {
  return valor === null || valor === undefined ? '' : String(valor).trim();
}

function responder(objeto) {
  return ContentService.createTextOutput(JSON.stringify(objeto)).setMimeType(ContentService.MimeType.JSON);
}
