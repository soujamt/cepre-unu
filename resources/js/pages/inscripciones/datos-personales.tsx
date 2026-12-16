import { useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CircleCheck, IdCard, UserPen } from '@keyline-icons/react/fill';
import { useState } from 'react';
import { Aviso } from '@/components/aviso';
import { CampoArea, CampoSelect, CampoTexto } from '@/components/campo';
import { CamposPersona } from '@/components/asistente/campos-persona';
import type { CatalogosPersona, EtiquetasUbigeo } from '@/components/asistente/campos-persona';
import { Opciones, Seccion } from '@/components/asistente/comunes';
import { Enlace } from '@/components/enlace';
import { InsigniaEstado } from '@/components/insignia-estado';
import { Panel } from '@/components/panel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { nombreEstadoInscripcion } from '@/lib/estado-inscripcion';
import { inicio } from '@/routes';
import { detalle, index } from '@/routes/inscripciones';
import { documento as revisarDocumento, guardar } from '@/routes/inscripciones/datos-personales';

type Formulario = Record<string, string | boolean>;

interface PropsDatosPersonales {
    inscripcion: {
        id: string;
        codigo: string;
        estado: string;
        enRevision: boolean;
        postulante: string;
        documento: string | null;
        proceso: string | null;
    };
    /** Datos registrados, con los nombres del formulario del asistente. */
    persona: Formulario;
    etiquetas: EtiquetasUbigeo;
    catalogos: CatalogosPersona;
}

/** Lo que el servidor dice del documento escrito: quién más lo tiene y, con DNI, los nombres de RENIEC. */
interface RevisionDocumento {
    numero: string;
    registrado: { nombre: string; inscripcion: string | null } | null;
    reniec: {
        encontrado: boolean;
        disponible: boolean;
        mensaje: string;
        datos: { nombres: string; apellido_paterno: string; apellido_materno: string } | null;
    } | null;
}

/** Datos que se comparan, en el orden del formulario, con el catálogo de los que se eligen de una lista. */
const CAMPOS: { campo: string; etiqueta: string; catalogo?: keyof CatalogosPersona }[] = [
    { campo: 'id_tipo_documento', etiqueta: 'Tipo de documento', catalogo: 'tiposDocumento' },
    { campo: 'numero_documento', etiqueta: 'Número de documento' },
    { campo: 'apellido_paterno', etiqueta: 'Primer apellido' },
    { campo: 'apellido_materno', etiqueta: 'Segundo apellido' },
    { campo: 'apellido_casada', etiqueta: 'Apellido de casado(a)' },
    { campo: 'nombres', etiqueta: 'Nombres' },
    { campo: 'fecha_nacimiento', etiqueta: 'Fecha de nacimiento' },
    { campo: 'sexo', etiqueta: 'Sexo', catalogo: 'sexos' },
    { campo: 'id_estado_civil', etiqueta: 'Estado civil', catalogo: 'estadosCiviles' },
    { campo: 'id_pais_nacimiento', etiqueta: 'País de nacimiento', catalogo: 'paises' },
    { campo: 'id_nacionalidad', etiqueta: 'Nacionalidad', catalogo: 'nacionalidades' },
    { campo: 'id_ubigeo_nacimiento', etiqueta: 'Ubigeo de nacimiento' },
    { campo: 'id_ubigeo_domicilio', etiqueta: 'Ubigeo de domicilio' },
    { campo: 'direccion', etiqueta: 'Dirección' },
    { campo: 'celular', etiqueta: 'Celular' },
    { campo: 'telefono', etiqueta: 'Teléfono' },
    { campo: 'correo_electronico', etiqueta: 'Correo electrónico' },
    { campo: 'nombre_apoderado', etiqueta: 'Apoderado' },
    { campo: 'celular_apoderado', etiqueta: 'Celular del apoderado' },
    { campo: 'discapacidad', etiqueta: 'Discapacidad' },
    { campo: 'id_tipo_discapacidad', etiqueta: 'Tipo de discapacidad', catalogo: 'tiposDiscapacidad' },
    { campo: 'tipo_lengua_materna', etiqueta: 'Lengua materna', catalogo: 'lenguasMaternas' },
    { campo: 'id_identidad_etnica', etiqueta: 'Identidad étnica', catalogo: 'identidadesEtnicas' },
    { campo: 'id_lengua_nativa', etiqueta: 'Lengua nativa', catalogo: 'lenguasNativas' },
    { campo: 'id_lengua_extranjera', etiqueta: 'Lengua extranjera', catalogo: 'lenguasExtranjeras' },
    { campo: 'observacion', etiqueta: 'Observación' },
];

/** Se guardan en mayúsculas y con un solo espacio entre palabras; el correo, en minúsculas. */
const EN_MAYUSCULAS = [
    'apellido_paterno',
    'apellido_materno',
    'apellido_casada',
    'nombres',
    'direccion',
    'nombre_apoderado',
    'observacion',
];

/**
 * Valor como queda guardado: sin espacios de más, en mayúsculas o minúsculas, y vacío si
 * deja de aplicar (segundo apellido con "solo un apellido", lengua que no corresponde...).
 */
function guardado(datos: Formulario, campo: string): string {
    const lengua = String(datos.tipo_lengua_materna ?? '');
    const vacio =
        (campo === 'apellido_materno' && datos.solo_un_apellido === true) ||
        (campo === 'apellido_casada' && datos.tiene_apellido_casada !== true) ||
        (campo === 'id_tipo_discapacidad' && datos.discapacidad !== true) ||
        (campo === 'id_lengua_nativa' && lengua !== 'NATIVA') ||
        (campo === 'id_lengua_extranjera' && lengua !== 'EXTRANJERA');

    if (vacio) {
        return '';
    }

    const valor = typeof datos[campo] === 'boolean' ? (datos[campo] ? 'Sí' : 'No') : String(datos[campo] ?? '').trim();

    if (EN_MAYUSCULAS.includes(campo)) {
        return valor.replace(/\s+/g, ' ').toLocaleUpperCase('es-PE');
    }

    return campo === 'correo_electronico' ? valor.toLocaleLowerCase('es-PE') : valor;
}

export default function DatosPersonales({
    inscripcion,
    persona,
    etiquetas: etiquetasIniciales,
    catalogos,
}: PropsDatosPersonales) {
    const formulario = useForm<Formulario>({ ...persona, motivo: '' });
    const { data } = formulario;
    const [etiquetas, setEtiquetas] = useState<EtiquetasUbigeo>(etiquetasIniciales);
    const [confirmando, setConfirmando] = useState(false);
    const [revision, setRevision] = useState<RevisionDocumento | null>(null);
    const [revisando, setRevisando] = useState(false);
    const [avisoReniec, setAvisoReniec] = useState<{ tono: 'exito' | 'aviso' | 'peligro'; mensaje: string } | null>(
        null,
    );

    const texto = (campo: string): string => String(data[campo] ?? '');
    const errores = formulario.errors as Partial<Record<string, string>>;
    const esDni = catalogos.tipoDocumentoDni !== '' && texto('id_tipo_documento') === catalogos.tipoDocumentoDni;
    const numero = esDni ? texto('numero_documento').replace(/\D/g, '') : texto('numero_documento').trim();
    const cambiaDocumento =
        texto('id_tipo_documento') !== String(persona.id_tipo_documento) || numero !== String(persona.numero_documento);
    /** La revisión vale para el documento que está escrito ahora. */
    const revisionVigente = revision !== null && revision.numero === numero ? revision : null;
    const bloqueado = cambiaDocumento && revisionVigente?.registrado?.inscripcion != null;

    const legible = (datos: Formulario, campo: string, catalogo?: keyof CatalogosPersona): string => {
        const valor = guardado(datos, campo);

        if (valor === '') {
            return '—';
        }

        if (catalogo) {
            const opciones = catalogos[catalogo];

            return Array.isArray(opciones)
                ? (opciones.find((opcion) => opcion.valor === valor)?.nombre ?? valor)
                : valor;
        }

        if (campo === 'fecha_nacimiento') {
            return valor.split('-').reverse().join('/');
        }

        if (campo === 'id_ubigeo_nacimiento' || campo === 'id_ubigeo_domicilio') {
            const clave = campo === 'id_ubigeo_nacimiento' ? 'ubigeoNacimiento' : 'ubigeoDomicilio';

            return (datos === persona ? etiquetasIniciales[clave] : etiquetas[clave]) || valor;
        }

        return valor;
    };

    const cambios = CAMPOS.filter(({ campo }) => guardado(persona, campo) !== guardado(data, campo)).map(
        ({ campo, etiqueta, catalogo }) => ({
            campo: etiqueta,
            antes: legible(persona, campo, catalogo),
            despues: legible(data, campo, catalogo),
        }),
    );

    const cambiar = (campo: string, valor: string | boolean): void => {
        formulario.setData(campo, valor);

        if (campo === 'numero_documento' || campo === 'id_tipo_documento') {
            setAvisoReniec(null);
        }
    };

    /** Revisa el documento escrito; con traerNombres, completa los nombres según RENIEC. */
    const revisar = async (traerNombres: boolean): Promise<RevisionDocumento | null> => {
        if (texto('id_tipo_documento') === '' || numero === '') {
            return null;
        }

        setRevisando(true);

        try {
            const respuesta = await fetch(
                revisarDocumento.url(inscripcion.id, {
                    query: { tipo: texto('id_tipo_documento'), numero, reniec: traerNombres ? 1 : 0 },
                }),
                {
                    headers: { Accept: 'application/json' },
                },
            );

            if (!respuesta.ok) {
                return null;
            }

            const resultado = (await respuesta.json()) as RevisionDocumento;
            setRevision(resultado);

            if (traerNombres && resultado.reniec) {
                const nombres = resultado.reniec.datos;

                if (nombres) {
                    formulario.setData((actuales) => ({
                        ...actuales,
                        numero_documento: resultado.numero,
                        apellido_paterno: nombres.apellido_paterno,
                        apellido_materno: nombres.apellido_materno,
                        solo_un_apellido: nombres.apellido_materno === '' ? true : actuales.solo_un_apellido,
                        nombres: nombres.nombres,
                    }));
                }

                setAvisoReniec({
                    tono: nombres ? 'exito' : resultado.reniec.disponible ? 'peligro' : 'aviso',
                    mensaje: resultado.reniec.mensaje,
                });
            }

            return resultado;
        } finally {
            setRevisando(false);
        }
    };

    const revisarYConfirmar = async (): Promise<void> => {
        if (cambiaDocumento && revisionVigente === null) {
            await revisar(false);
        }

        setConfirmando(true);
    };

    const confirmar = (): void => {
        formulario.put(guardar.url(inscripcion.id), {
            preserveScroll: true,
            onError: (errores) => {
                if (Object.keys(errores).some((clave) => clave !== 'motivo' && clave !== 'cambios')) {
                    setConfirmando(false);
                }
            },
        });
    };

    const erroresCampos = Object.fromEntries(
        Object.entries(errores).filter(([clave]) => clave !== 'motivo' && clave !== 'cambios'),
    );
    const hayErroresCampos = Object.keys(erroresCampos).length > 0;

    return (
        <div className="space-y-6">
            <div className="to-index-50/50 shadow-card dark:to-index-500/[0.05] flex flex-col gap-4 rounded-2xl border border-zinc-200/80 bg-linear-to-br from-white p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between dark:border-white/[0.07] dark:from-white/[0.03] dark:shadow-none">
                <div className="min-w-0 space-y-2">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge variant="default" className="font-mono text-[13px]">
                            {inscripcion.codigo}
                        </Badge>
                        <InsigniaEstado estado={nombreEstadoInscripcion(inscripcion.estado)} />
                        {inscripcion.enRevision && <Badge variant="aviso">En revisión</Badge>}
                    </div>
                    <h2 className="text-xl font-semibold tracking-tight text-zinc-900 dark:text-white">
                        {inscripcion.postulante}
                    </h2>
                    <p className="text-sm text-zinc-500 dark:text-zinc-400">
                        Documento <span className="font-mono">{inscripcion.documento}</span> · Proceso{' '}
                        {inscripcion.proceso}
                    </p>
                </div>
                <Button variant="outline" asChild>
                    <Enlace href={detalle.url(inscripcion.id)}>
                        <ArrowLeft className="size-4.5" />
                        Volver al detalle
                    </Enlace>
                </Button>
            </div>

            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <Panel
                    titulo="Datos del postulante"
                    descripcion="Corrija solo lo que esté mal. Antes de guardar se le pedirá confirmar y escribir el motivo."
                >
                    <div className="space-y-6">
                        <Seccion
                            titulo="Identificación"
                            descripcion="Con DNI, use Consultar RENIEC para traer los apellidos y nombres tal como figuran en el documento."
                        >
                            <div className="grid gap-4 sm:grid-cols-[1fr_1fr_auto]">
                                <CampoSelect
                                    etiqueta="Tipo documento"
                                    value={texto('id_tipo_documento')}
                                    onChange={(evento) => cambiar('id_tipo_documento', evento.target.value)}
                                    error={errores.id_tipo_documento}
                                    requerido
                                >
                                    <Opciones opciones={catalogos.tiposDocumento} vacio="Seleccionar tipo" />
                                </CampoSelect>
                                <CampoTexto
                                    etiqueta="Número documento"
                                    inputMode={esDni ? 'numeric' : 'text'}
                                    maxLength={12}
                                    value={texto('numero_documento')}
                                    onChange={(evento) => cambiar('numero_documento', evento.target.value)}
                                    onBlur={() => cambiaDocumento && revisionVigente === null && void revisar(false)}
                                    error={errores.numero_documento}
                                    requerido
                                />
                                {esDni && (
                                    <Button
                                        size="lg"
                                        variant="outline"
                                        onClick={() => void revisar(true)}
                                        disabled={revisando || numero.length !== 8}
                                    >
                                        <IdCard className="size-4.5" />
                                        {revisando ? 'Consultando…' : 'Consultar RENIEC'}
                                    </Button>
                                )}
                            </div>
                            {avisoReniec && (
                                <Aviso tono={avisoReniec.tono} titulo="RENIEC">
                                    {avisoReniec.mensaje}
                                </Aviso>
                            )}
                            {cambiaDocumento && revisionVigente?.registrado && (
                                <Aviso
                                    tono={bloqueado ? 'peligro' : 'aviso'}
                                    titulo={
                                        bloqueado
                                            ? 'El documento ya tiene una inscripción en este proceso'
                                            : 'El documento ya está registrado'
                                    }
                                >
                                    {bloqueado
                                        ? `Pertenece a ${revisionVigente.registrado.nombre}, con la inscripción ${revisionVigente.registrado.inscripcion}. Anule la que sobra antes de corregir el documento.`
                                        : `Pertenece a ${revisionVigente.registrado.nombre}. Al guardar, esta inscripción pasa a ese registro y sus datos se actualizan con los de este formulario.`}
                                </Aviso>
                            )}
                        </Seccion>

                        <CamposPersona
                            valores={data}
                            catalogos={catalogos}
                            errores={errores}
                            etiquetas={etiquetas}
                            alCambiar={(campo, valor) => cambiar(campo, valor)}
                            alCambiarEtiqueta={(clave, valor) =>
                                setEtiquetas((actuales) => ({ ...actuales, [clave]: valor }))
                            }
                        />

                        {errores.cambios && !confirmando && (
                            <Aviso tono="peligro" titulo="No se guardó la corrección">
                                {errores.cambios}
                            </Aviso>
                        )}

                        <div className="flex flex-wrap items-center justify-end gap-2.5 border-t border-zinc-200/70 pt-5 dark:border-white/[0.06]">
                            {cambios.length === 0 && (
                                <span className="me-auto text-sm text-zinc-500 dark:text-zinc-400">
                                    Todavía no hay cambios.
                                </span>
                            )}
                            <Button variant="outline" asChild>
                                <Enlace href={detalle.url(inscripcion.id)}>Cancelar</Enlace>
                            </Button>
                            <Button
                                onClick={() => void revisarYConfirmar()}
                                disabled={cambios.length === 0 || revisando || bloqueado}
                            >
                                <UserPen className="size-4.5" />
                                Revisar y confirmar
                            </Button>
                        </div>
                    </div>
                </Panel>

                <Panel titulo="Antes de corregir" className="xl:sticky xl:top-0">
                    <ul className="space-y-3 text-sm text-pretty text-zinc-600 dark:text-zinc-300">
                        <li>
                            Los datos son de la persona: si tiene inscripciones en otros procesos, también se ven
                            corregidos allí.
                        </li>
                        <li>El cambio y su motivo quedan en el historial de la inscripción.</li>
                        <li>
                            <span className="font-medium text-zinc-800 dark:text-zinc-100">
                                Si corrige el documento:
                            </span>{' '}
                            la foto pasa al documento nuevo, los pagos ya validados se mantienen y en el Drive la fila
                            del alumno y su foto pasan al documento nuevo en la siguiente sincronización, con su
                            asistencia.
                        </li>
                        <li>Después de guardar, vuelva a imprimir la ficha y el carnet.</li>
                    </ul>
                </Panel>
            </div>

            <Dialog
                open={confirmando}
                onOpenChange={(abierto) => !abierto && !formulario.processing && setConfirmando(false)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Confirmar corrección · {inscripcion.codigo}</DialogTitle>
                        <DialogDescription>
                            Revise los datos que van a cambiar. La corrección y su motivo quedan registrados en el
                            historial de la inscripción.
                        </DialogDescription>
                    </DialogHeader>

                    <ul className="max-h-72 divide-y divide-zinc-100 overflow-y-auto rounded-xl border border-zinc-200/80 dark:divide-white/[0.05] dark:border-white/[0.08]">
                        {cambios.map((cambio) => (
                            <li key={cambio.campo} className="grid gap-1.5 px-3.5 py-3 text-sm">
                                <span className="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                    {cambio.campo}
                                </span>
                                <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span className="text-zinc-500 line-through decoration-zinc-300 dark:text-zinc-400 dark:decoration-zinc-600">
                                        {cambio.antes}
                                    </span>
                                    <ArrowRight className="size-4 shrink-0 text-zinc-400" />
                                    <span className="font-medium text-zinc-900 dark:text-white">{cambio.despues}</span>
                                </span>
                            </li>
                        ))}
                    </ul>

                    {cambiaDocumento && (
                        <Aviso tono="info" titulo="Cambia el documento">
                            {revisionVigente?.registrado && !bloqueado
                                ? `La inscripción pasa al registro de ${revisionVigente.registrado.nombre}. `
                                : ''}
                            La foto pasa al documento nuevo y el Drive mueve la fila del alumno y su foto en la
                            siguiente sincronización.
                        </Aviso>
                    )}

                    {hayErroresCampos && (
                        <Aviso tono="peligro" titulo="Revise el formulario">
                            Hay datos con errores; corríjalos antes de confirmar.
                        </Aviso>
                    )}

                    <CampoArea
                        etiqueta="Motivo de la corrección"
                        value={texto('motivo')}
                        onChange={(evento) => formulario.setData('motivo', evento.target.value)}
                        error={errores.motivo}
                        maxLength={500}
                        ayuda="Por ejemplo: error al registrar el DNI, verificado con el documento del postulante. Mínimo 10 caracteres."
                        requerido
                    />

                    {errores.cambios && (
                        <Aviso tono="peligro" titulo="No se guardó la corrección">
                            {errores.cambios}
                        </Aviso>
                    )}

                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setConfirmando(false)}
                            disabled={formulario.processing}
                        >
                            Cancelar
                        </Button>
                        <Button onClick={confirmar} disabled={formulario.processing || bloqueado}>
                            <CircleCheck className="size-4.5" />
                            {formulario.processing ? 'Guardando…' : 'Confirmar corrección'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

DatosPersonales.layout = {
    titulo: 'Corregir datos personales',
    subtitulo: 'Nombres, documento, nacimiento y contacto de una inscripción registrada.',
    icono: 'datosPersonales',
    migas: [
        { titulo: 'Inicio', href: inicio.url() },
        { titulo: 'Inscripciones', href: index.url() },
        { titulo: 'Corregir datos personales' },
    ],
};
