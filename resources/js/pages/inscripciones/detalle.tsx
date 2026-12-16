import { router, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, BadgeCheck, Eye, FileArrowUp, FileText, IdCard, Repeat, ShieldCheck, UserPen } from '@keyline-icons/react/fill';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { Aviso } from '@/components/aviso';
import { CampoArchivo, CampoTexto } from '@/components/campo';
import { Enlace } from '@/components/enlace';
import { InsigniaEstado } from '@/components/insignia-estado';
import { Panel } from '@/components/panel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { usePermiso } from '@/hooks/use-permiso';
import { etiquetaEscaneado, PESO_MAXIMO_DOCUMENTO_MB, TIPOS_DOCUMENTO_BENEFICIO } from '@/lib/documento-beneficio';
import { nombreEstadoInscripcion } from '@/lib/estado-inscripcion';
import { inicio } from '@/routes';
import { aprobar, carnet, datosPersonales, editar, ficha, index } from '@/routes/inscripciones';
import { guardar as guardarDocumento } from '@/routes/inscripciones/beneficio';
import { validar } from '@/routes/pagos';

interface PropsDetalle {
    inscripcion: {
        id: string;
        codigo: string;
        /** N° de registro del Drive: NRO_REG de la hoja DATA (1, 2, 3... en el proceso). */
        numeroDrive: number | null;
        estado: string;
        enRevision: boolean;
        /** APTO, o NO APTO con una cuota pagada: el QR dice si es APTO. */
        conCarnet: boolean;
        origen: string | null;
        fecha: string | null;
        motivoAnulacion: string | null;
        postulante: string;
        proceso: string | null;
        pago: { estado: string; pagado: number; total: number };
        /** Alumno de un convenio con una municipalidad: no paga. */
        convenio: { numero: string } | null;
        /** Alguna modalidad pide documento y no se subió escaneado. */
        faltaDocumento: boolean;
    };
    persona: Record<'tipoDocumento' | 'documento' | 'correo' | 'celular' | 'telefono' | 'apoderado' | 'celularApoderado' | 'nacimiento' | 'sexo' | 'direccion' | 'ubigeoNacimiento' | 'ubigeoDomicilio', string | null>;
    postulacion: Record<'carrera' | 'sede' | 'tipoSede' | 'modalidad' | 'turno' | 'aula' | 'enlaceAula' | 'colegio' | 'tipoColegio' | 'paisColegio', string | null> & { anioGraduacion: number | null };
    obligaciones: Obligacion[];
    cambios: {
        id: number;
        fecha: string | null;
        usuario: string | null;
        motivo: string;
        cambios: { campo: string; antes: string | null; despues: string | null }[];
    }[];
}

interface Obligacion {
    id: number;
    concepto: string | null;
    total: number;
    pagado: number;
    saldo: number;
    estado: string;
    /** Constancia o resolución que sustenta el beneficio, si la modalidad pide una. */
    documento: { tipo: string; nombre: string; numero: string | null; url: string | null } | null;
    pagos: { id: number; operacion: string | null; documento: string | null; fecha: string | null; monto: number; estado: string; validador: string | null }[];
}

const soles = (monto: number): string => `S/ ${monto.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

function Dato({ etiqueta, children }: { etiqueta: string; children: ReactNode }) {
    return (
        <div className="space-y-0.5">
            <dt className="text-xs text-zinc-500 dark:text-zinc-400">{etiqueta}</dt>
            <dd className="text-sm font-medium text-zinc-800 dark:text-zinc-100">{children ?? <span className="font-normal text-zinc-400 dark:text-zinc-500">No registrado</span>}</dd>
        </div>
    );
}

/**
 * Sube o reemplaza la constancia o resolución escaneada; el N° se puede corregir al subirla.
 */
function DialogoDocumento({ inscripcion, obligacion, alCerrar }: { inscripcion: string; obligacion: Obligacion | null; alCerrar: () => void }) {
    const formulario = useForm<{ numero: string; documento: File | null }>({ numero: '', documento: null });
    const documento = obligacion?.documento ?? null;

    useEffect(() => {
        formulario.setData({ numero: documento?.numero ?? '', documento: null });
        formulario.clearErrors();
    }, [obligacion?.id]);

    const guardar = (): void => {
        if (obligacion) {
            formulario.post(guardarDocumento.url({ inscripcion, obligacion: obligacion.id }), { forceFormData: true, preserveScroll: true, onSuccess: alCerrar });
        }
    };

    return (
        <Dialog open={obligacion !== null} onOpenChange={(abierto) => !abierto && !formulario.processing && alCerrar()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {documento?.url ? 'Reemplazar' : 'Subir'} {etiquetaEscaneado(documento?.nombre).toLowerCase()}
                    </DialogTitle>
                    <DialogDescription>{obligacion?.concepto}. Queda guardada en la inscripción como sustento del beneficio.</DialogDescription>
                </DialogHeader>

                <div className="grid gap-4">
                    <CampoTexto
                        etiqueta={documento?.tipo ?? 'N° del documento'}
                        autoComplete="off"
                        value={formulario.data.numero}
                        onChange={(evento) => formulario.setData('numero', evento.target.value)}
                        error={formulario.errors.numero}
                        requerido
                    />
                    <CampoArchivo
                        etiqueta={etiquetaEscaneado(documento?.nombre)}
                        nombre={formulario.data.documento?.name ?? null}
                        accept={TIPOS_DOCUMENTO_BENEFICIO}
                        pesoMaximoMb={PESO_MAXIMO_DOCUMENTO_MB}
                        alElegir={(archivo) => formulario.setData('documento', archivo)}
                        error={formulario.errors.documento}
                        ayuda="PDF, JPG o PNG de hasta 5 MB."
                        requerido
                    />
                </div>

                <DialogFooter>
                    <Button variant="outline" onClick={alCerrar} disabled={formulario.processing}>
                        Cancelar
                    </Button>
                    <Button onClick={guardar} disabled={formulario.data.documento === null || formulario.processing}>
                        <FileArrowUp className="size-4.5" />
                        {formulario.processing ? 'Guardando…' : 'Guardar documento'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export default function Detalle({ inscripcion, persona, postulacion, obligaciones, cambios }: PropsDetalle) {
    const puede = usePermiso();
    const [subiendo, setSubiendo] = useState<Obligacion | null>(null);
    const puedeSubirDocumento = puede('inscripcion_editar') && inscripcion.estado !== 'ANULADO';
    const conSaldo = inscripcion.pago.estado === 'PENDIENTE' || inscripcion.pago.estado === 'PARCIAL';
    const porcentaje = inscripcion.pago.total === 0 ? 100 : Math.min(100, Math.round((inscripcion.pago.pagado / inscripcion.pago.total) * 100));

    return (
        <div className="space-y-6">
            <div className="to-index-50/50 shadow-card dark:to-index-500/[0.05] flex flex-col gap-5 rounded-2xl border border-zinc-200/80 bg-linear-to-br from-white p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between dark:border-white/[0.07] dark:from-white/[0.03] dark:shadow-none">
                <div className="min-w-0 space-y-2">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge variant="default" className="font-mono text-[13px]">
                            {inscripcion.codigo}
                        </Badge>
                        <InsigniaEstado estado={nombreEstadoInscripcion(inscripcion.estado)} />
                        {inscripcion.enRevision && <Badge variant="aviso">En revisión</Badge>}
                        {inscripcion.origen && <Badge variant="secondary">{inscripcion.origen}</Badge>}
                    </div>
                    <h2 className="text-xl font-semibold tracking-tight text-zinc-900 dark:text-white">{inscripcion.postulante}</h2>
                    <p className="text-sm text-zinc-500 dark:text-zinc-400">
                        Proceso {inscripcion.proceso}
                        {inscripcion.numeroDrive !== null && ` · N° registro Drive ${inscripcion.numeroDrive}`} · inscrito el {inscripcion.fecha}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <Enlace href={index.url()}>
                            <ArrowLeft className="size-4.5" />
                            Volver
                        </Enlace>
                    </Button>
                    <Button variant="outline" asChild>
                        <a href={ficha.url(inscripcion.id)} target="_blank" rel="noopener">
                            <FileText className="size-4.5" />
                            Ficha
                        </a>
                    </Button>
                    {inscripcion.conCarnet && (
                        <Button variant="outline" asChild>
                            <a href={carnet.url(inscripcion.id)} target="_blank" rel="noopener">
                                <IdCard className="size-4.5" />
                                Carnet
                            </a>
                        </Button>
                    )}
                    {inscripcion.estado !== 'ANULADO' && puede('inscripcion_editar') && (
                        <>
                            <Button variant="outline" asChild>
                                <Enlace href={datosPersonales.url(inscripcion.id)}>
                                    <UserPen className="size-4.5" />
                                    Corregir datos
                                </Enlace>
                            </Button>
                            <Button variant="outline" asChild>
                                <Enlace href={editar.url(inscripcion.id)}>
                                    <Repeat className="size-4.5" />
                                    Editar postulación
                                </Enlace>
                            </Button>
                        </>
                    )}
                    {inscripcion.enRevision && puede('inscripcion_estado') && (
                        <Button onClick={() => router.post(aprobar.url(inscripcion.id), {}, { preserveScroll: true })}>
                            <ShieldCheck className="size-4.5" />
                            Aprobar revisión
                        </Button>
                    )}
                </div>
            </div>

            {inscripcion.estado === 'ANULADO' && inscripcion.motivoAnulacion && (
                <Aviso tono="peligro" titulo="Inscripción anulada">
                    {inscripcion.motivoAnulacion}
                </Aviso>
            )}

            {inscripcion.enRevision && inscripcion.convenio && (
                <Aviso tono="aviso" titulo="Faltan los requisitos del convenio">
                    Verifique el certificado de estudios de 4.° y 5.° de secundaria en un colegio del distrito y la constancia de morador; luego apruebe la revisión.
                </Aviso>
            )}

            {inscripcion.enRevision && inscripcion.faltaDocumento && (
                <Aviso tono="aviso" titulo="Falta el documento escaneado del beneficio">
                    Revise la constancia o resolución del postulante y súbala en el panel Pago antes de aprobar la revisión.
                </Aviso>
            )}

            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
                <div className="space-y-5">
                    <Panel titulo="Datos del postulante" acciones={persona.tipoDocumento && <Badge variant="secondary">{persona.tipoDocumento}</Badge>}>
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <Dato etiqueta="Número de documento">{persona.documento && <span className="font-mono">{persona.documento}</span>}</Dato>
                            <Dato etiqueta="Fecha de nacimiento">{persona.nacimiento}</Dato>
                            <Dato etiqueta="Sexo">{persona.sexo}</Dato>
                            <Dato etiqueta="Correo electrónico">{persona.correo}</Dato>
                            <Dato etiqueta="Celular">{persona.celular}</Dato>
                            <Dato etiqueta="Teléfono">{persona.telefono}</Dato>
                            <Dato etiqueta="Apoderado">
                                {persona.apoderado && (
                                    <>
                                        {persona.apoderado}
                                        {persona.celularApoderado && <span className="block text-xs font-normal text-zinc-500 tabular-nums">{persona.celularApoderado}</span>}
                                    </>
                                )}
                            </Dato>
                            <Dato etiqueta="Dirección">{persona.direccion}</Dato>
                            <Dato etiqueta="Ubigeo de nacimiento">{persona.ubigeoNacimiento}</Dato>
                            <Dato etiqueta="Ubigeo de domicilio">{persona.ubigeoDomicilio}</Dato>
                        </dl>
                    </Panel>

                    <Panel titulo="Postulación">
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <Dato etiqueta="Carrera">{postulacion.carrera}</Dato>
                            <Dato etiqueta={postulacion.tipoSede ?? 'Sede'}>
                                {postulacion.sede}
                                {inscripcion.convenio && <span className="block text-xs font-normal text-zinc-500">Convenio N° {inscripcion.convenio.numero}</span>}
                            </Dato>
                            <Dato etiqueta="Modalidad">{postulacion.modalidad}</Dato>
                            <Dato etiqueta="Turno">{postulacion.turno}</Dato>
                            <Dato etiqueta="Aula asignada">
                                {postulacion.aula ?? 'Sin aula asignada'}
                                {postulacion.enlaceAula && (
                                    <a href={postulacion.enlaceAula} target="_blank" rel="noopener noreferrer" className="text-index-600 dark:text-index-300 block text-xs font-normal hover:underline">
                                        Enlace de la clase
                                    </a>
                                )}
                            </Dato>
                            <Dato etiqueta="Año de egreso">{postulacion.anioGraduacion}</Dato>
                            <Dato etiqueta="Colegio">{postulacion.colegio}</Dato>
                            <Dato etiqueta="Tipo de colegio">{postulacion.tipoColegio ?? postulacion.paisColegio}</Dato>
                        </dl>
                    </Panel>

                    {cambios.length > 0 && (
                        <Panel titulo="Historial de cambios" descripcion="Correcciones de datos personales y cambios de la postulación hechos después de registrar la inscripción.">
                            <ol className="space-y-4">
                                {cambios.map((registro) => (
                                    <li key={registro.id} className="border-index-200 dark:border-index-500/30 relative border-s-2 ps-4">
                                        <p className="text-xs text-zinc-500 dark:text-zinc-400">
                                            {registro.fecha}
                                            {registro.usuario && ` · ${registro.usuario}`}
                                        </p>
                                        <ul className="mt-1.5 space-y-1 text-sm">
                                            {registro.cambios.map((cambio) => (
                                                <li key={cambio.campo} className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                    <span className="text-zinc-500 dark:text-zinc-400">{cambio.campo}:</span>
                                                    <span className="text-zinc-500 line-through decoration-zinc-300 dark:text-zinc-400 dark:decoration-zinc-600">{cambio.antes ?? '—'}</span>
                                                    <ArrowRight className="size-3.5 shrink-0 text-zinc-400" />
                                                    <span className="font-medium text-zinc-900 dark:text-white">{cambio.despues ?? '—'}</span>
                                                </li>
                                            ))}
                                        </ul>
                                        <p className="mt-1.5 text-sm text-pretty text-zinc-600 italic dark:text-zinc-300">“{registro.motivo}”</p>
                                    </li>
                                ))}
                            </ol>
                        </Panel>
                    )}
                </div>

                <div className="space-y-5 xl:sticky xl:top-0">
                    <Panel titulo="Pago" descripcion={`${soles(inscripcion.pago.pagado)} de ${soles(inscripcion.pago.total)}`} acciones={<InsigniaEstado estado={inscripcion.pago.estado} />}>
                        <div className="space-y-4">
                            <div className="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-white/[0.06]">
                                <div className="h-full rounded-full bg-linear-to-r from-[#34d399] to-[#10b981]" style={{ width: `${porcentaje}%` }} />
                            </div>
                            {obligaciones.length === 0 && (
                                <p className="text-sm text-zinc-500">{inscripcion.convenio ? `Paga la municipalidad (convenio N° ${inscripcion.convenio.numero}).` : 'No existen obligaciones registradas.'}</p>
                            )}
                            {obligaciones.map((obligacion) => (
                                <div key={obligacion.id} className="space-y-2.5 rounded-xl border border-zinc-200/80 p-3.5 dark:border-white/[0.08]">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-medium text-zinc-900 dark:text-white">{obligacion.concepto}</p>
                                            <p className="text-xs text-zinc-500 tabular-nums dark:text-zinc-400">
                                                Total {soles(obligacion.total)} · Saldo {soles(obligacion.saldo)}
                                            </p>
                                        </div>
                                        <InsigniaEstado estado={obligacion.estado} />
                                    </div>
                                    {obligacion.documento && (
                                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-zinc-50 px-3 py-2 dark:bg-white/[0.03]">
                                            <span className="min-w-0">
                                                <span className="block text-xs text-zinc-500 dark:text-zinc-400">{obligacion.documento.tipo}</span>
                                                <span className="block truncate font-mono text-sm font-medium text-zinc-800 dark:text-zinc-100">{obligacion.documento.numero ?? 'Sin número'}</span>
                                            </span>
                                            <span className="flex flex-wrap items-center gap-1.5">
                                                {obligacion.documento.url ? (
                                                    <Button variant="outline" size="sm" asChild>
                                                        <a href={obligacion.documento.url} target="_blank" rel="noopener">
                                                            <Eye className="size-4" />
                                                            Ver {obligacion.documento.nombre}
                                                        </a>
                                                    </Button>
                                                ) : (
                                                    <Badge variant="aviso">Falta {etiquetaEscaneado(obligacion.documento.nombre).toLowerCase()}</Badge>
                                                )}
                                                {puedeSubirDocumento && (
                                                    <Button variant="outline" size="sm" onClick={() => setSubiendo(obligacion)}>
                                                        <FileArrowUp className="size-4" />
                                                        {obligacion.documento.url ? 'Reemplazar' : 'Subir'}
                                                    </Button>
                                                )}
                                            </span>
                                        </div>
                                    )}
                                    {obligacion.pagos.length > 0 && (
                                        <ul className="divide-y divide-zinc-100 border-t border-zinc-100 text-sm dark:divide-white/[0.05] dark:border-white/[0.05]">
                                            {obligacion.pagos.map((pago) => (
                                                <li key={pago.id} className="flex items-center justify-between gap-3 pt-2">
                                                    <span className="min-w-0 text-zinc-600 dark:text-zinc-300">
                                                        Op. <span className="font-mono">{pago.operacion}</span> · {pago.fecha}
                                                        {pago.validador && <span className="block text-xs text-zinc-400">Validó {pago.validador}</span>}
                                                    </span>
                                                    <span className="font-medium tabular-nums">{soles(pago.monto)}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            ))}
                            {conSaldo && inscripcion.estado !== 'ANULADO' && puede('pago_crear') && (
                                <Button variant="outline" asChild className="w-full">
                                    <Enlace href={validar.url({ query: { buscar: inscripcion.codigo } })}>
                                        <BadgeCheck className="size-4.5" />
                                        Validar un pago
                                    </Enlace>
                                </Button>
                            )}
                        </div>
                    </Panel>
                </div>
            </div>

            <DialogoDocumento inscripcion={inscripcion.id} obligacion={subiendo} alCerrar={() => setSubiendo(null)} />
        </div>
    );
}

Detalle.layout = {
    titulo: 'Detalle de inscripción',
    subtitulo: 'Datos del postulante, su postulación y el estado de sus pagos.',
    icono: 'detalle',
    migas: [{ titulo: 'Inicio', href: inicio.url() }, { titulo: 'Inscripciones', href: index.url() }, { titulo: 'Detalle' }],
};
