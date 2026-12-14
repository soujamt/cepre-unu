import { useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CircleCheck, Repeat } from '@keyline-icons/react/fill';
import { useState } from 'react';
import { Aviso } from '@/components/aviso';
import { CampoArea, CampoSelect, CampoTexto } from '@/components/campo';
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
import { detalle, index, postulacion } from '@/routes/inscripciones';

interface OpcionSede {
    valor: string;
    nombre: string;
    carreras: { valor: string; nombre: string }[];
}

/** Modalidad que se puede asignar, con su oferta: las carreras de cada sede dependen de la modalidad. */
interface OpcionModalidad {
    valor: string;
    nombre: string;
    condicion: 'EGRESADO' | 'EN_COLEGIO' | null;
    /** La que el alta asigna a su condición de egreso. */
    sugerida: boolean;
    sedes: OpcionSede[];
}

/** Turno de una sede: cada sede ofrece los turnos donde tiene aulas. */
interface OpcionTurno {
    valor: string;
    sede: string;
    nombre: string;
    libres: number;
}

interface RequisitoCambio {
    disponible: boolean;
    concepto: string | null;
    monto: number | null;
    hasta: string | null;
}

interface PagoLibre {
    id: number;
    operacion: string | null;
    monto: number;
    fecha: string | null;
    ubicacion: string | null;
}

type CambioCobrado = 'carrera' | 'turno';

interface PropsEditar {
    inscripcion: {
        id: string;
        codigo: string;
        estado: string;
        enRevision: boolean;
        postulante: string;
        documento: string | null;
        proceso: string | null;
        modalidad: string | null;
        aula: string | null;
        anioEgreso: string;
        idModalidad: string;
        sede: string;
        carrera: string;
        turno: string;
    };
    modalidades: OpcionModalidad[];
    /** Último año de egreso que entra como egresado; los posteriores están en el colegio. */
    anioMaximoOrdinario: number | null;
    anioEgresoMaximo: number;
    turnos: OpcionTurno[];
    requisitos: Record<CambioCobrado, RequisitoCambio>;
    pagosLibres: PagoLibre[];
}

interface Cambio {
    campo: string;
    antes: string;
    despues: string;
}

const soles = (monto: number): string =>
    `S/ ${monto.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const nombresCambio: Record<CambioCobrado, string> = { carrera: 'cambio de carrera', turno: 'cambio de turno' };

export default function Editar({
    inscripcion,
    modalidades,
    anioMaximoOrdinario,
    anioEgresoMaximo,
    turnos,
    requisitos,
    pagosLibres,
}: PropsEditar) {
    const [confirmando, setConfirmando] = useState(false);
    const formulario = useForm({
        anio_egreso: inscripcion.anioEgreso,
        modalidad: inscripcion.idModalidad,
        sede: inscripcion.sede,
        carrera: inscripcion.carrera,
        turno: inscripcion.turno,
        motivo: '',
        pago_carrera: '',
        pago_turno: '',
    });
    const { data } = formulario;
    type Datos = typeof data;

    const todasLasSedes = modalidades.flatMap((modalidad) => modalidad.sedes);
    const nombreModalidad = (valor: string): string =>
        modalidades.find((modalidad) => modalidad.valor === valor)?.nombre ?? '—';
    const sedesDe = (modalidad: string): OpcionSede[] =>
        modalidades.find((opcion) => opcion.valor === modalidad)?.sedes ?? [];
    const nombreSede = (valor: string): string => todasLasSedes.find((sede) => sede.valor === valor)?.nombre ?? '—';
    const carrerasDeSede = (modalidad: string, sede: string): OpcionSede['carreras'] =>
        sedesDe(modalidad).find((opcion) => opcion.valor === sede)?.carreras ?? [];
    const nombreCarrera = (valor: string): string =>
        todasLasSedes.flatMap((sede) => sede.carreras).find((carrera) => carrera.valor === valor)?.nombre ?? '—';
    const nombreTurno = (valor: string): string => turnos.find((turno) => turno.valor === valor)?.nombre ?? '—';
    const turnosDeSede = (sede: string): OpcionTurno[] => turnos.filter((turno) => turno.sede === sede);
    const esTurnoActual = (turno: OpcionTurno): boolean =>
        turno.sede === inscripcion.sede && turno.valor === inscripcion.turno;

    /** Como en el alta: hasta el año máximo del proceso es egresado; después, aún está en el colegio. */
    const anioValido = /^\d{4}$/.test(data.anio_egreso);
    const sugeridaPara = (anio: string): OpcionModalidad | undefined => {
        if (!/^\d{4}$/.test(anio) || anioMaximoOrdinario === null) {
            return undefined;
        }

        const condicion = Number(anio) <= anioMaximoOrdinario ? 'EGRESADO' : 'EN_COLEGIO';

        return modalidades.find((modalidad) => modalidad.sugerida && modalidad.condicion === condicion);
    };
    const sugerida = sugeridaPara(data.anio_egreso);
    const elegidaAMano = sugerida !== undefined && data.modalidad !== '' && data.modalidad !== sugerida.valor;
    const cambiaModalidad = data.modalidad !== '' && data.modalidad !== inscripcion.idModalidad;

    const cambios: Cambio[] = [
        {
            campo: 'Año de egreso',
            antes: inscripcion.anioEgreso || '—',
            despues: data.anio_egreso || '—',
            distinto: data.anio_egreso !== inscripcion.anioEgreso,
        },
        {
            campo: 'Modalidad',
            antes: nombreModalidad(inscripcion.idModalidad),
            despues: nombreModalidad(data.modalidad),
            distinto: cambiaModalidad,
        },
        {
            campo: 'Sede',
            antes: nombreSede(inscripcion.sede),
            despues: nombreSede(data.sede),
            distinto: data.sede !== inscripcion.sede,
        },
        {
            campo: 'Carrera',
            antes: nombreCarrera(inscripcion.carrera),
            despues: nombreCarrera(data.carrera),
            distinto: data.carrera !== inscripcion.carrera,
        },
        {
            campo: 'Turno',
            antes: nombreTurno(inscripcion.turno),
            despues: nombreTurno(data.turno),
            distinto: data.turno !== inscripcion.turno,
        },
    ]
        .filter((cambio) => cambio.distinto)
        .map(({ campo, antes, despues }) => ({ campo, antes, despues }));

    const cambiaTurno = data.turno !== '' && data.turno !== inscripcion.turno;
    /** El aula es de la sede y del turno: cambiar cualquiera de los dos reasigna el aula. */
    const cambiaAula = cambiaTurno || (data.sede !== '' && data.sede !== inscripcion.sede);
    const cambiaCarrera = data.carrera !== '' && data.carrera !== inscripcion.carrera;
    /** Si la nueva modalidad no ofrece la carrera actual en la sede actual, el cambio de carrera es forzado y no se cobra. */
    const carreraForzada =
        cambiaCarrera &&
        cambiaModalidad &&
        !carrerasDeSede(data.modalidad, inscripcion.sede).some((carrera) => carrera.valor === inscripcion.carrera);
    /** El cambio de carrera y el de turno se cobran por separado, cada uno con su regla de pago. */
    const cobrados = (['carrera', 'turno'] as const).filter((cambio) =>
        cambio === 'carrera' ? cambiaCarrera && !carreraForzada : cambiaTurno,
    );
    const campoPago = (cambio: CambioCobrado): 'pago_carrera' | 'pago_turno' =>
        cambio === 'carrera' ? 'pago_carrera' : 'pago_turno';
    const pideCobro = (cambio: CambioCobrado): boolean =>
        requisitos[cambio].disponible && (requisitos[cambio].monto ?? 0) > 0;
    const pagoElegido = (cambio: CambioCobrado): PagoLibre | undefined =>
        pagosLibres.find((pago) => String(pago.id) === data[campoPago(cambio)]);
    const pagosPara = (cambio: CambioCobrado): PagoLibre[] => {
        const otro = data[campoPago(cambio === 'carrera' ? 'turno' : 'carrera')];

        return pagosLibres.filter(
            (pago) =>
                pago.monto >= (requisitos[cambio].monto ?? 0) &&
                (String(pago.id) !== otro || !cobrados.includes(cambio === 'carrera' ? 'turno' : 'carrera')),
        );
    };
    const cobrosListos = cobrados.every(
        (cambio) => requisitos[cambio].disponible && (!pideCobro(cambio) || pagoElegido(cambio) !== undefined),
    );
    /** Error general del servidor: no hubo cambios o el nuevo turno no tiene cupo. */
    const errorCambios = (formulario.errors as Partial<Record<string, string>>).cambios;
    const completo =
        anioValido && data.modalidad !== '' && data.sede !== '' && data.carrera !== '' && data.turno !== '';

    const resumenPago = (cambio: CambioCobrado): string => {
        const pago = pagoElegido(cambio);

        return pideCobro(cambio) && pago ? `Op. ${pago.operacion ?? '—'} · ${soles(pago.monto)}` : 'Sin costo';
    };

    const cambiarSede = (sede: string): void => {
        const conservaCarrera = carrerasDeSede(data.modalidad, sede).some((carrera) => carrera.valor === data.carrera);
        const conservaTurno = turnosDeSede(sede).some((turno) => turno.valor === data.turno);
        formulario.setData({
            ...data,
            sede,
            carrera: conservaCarrera ? data.carrera : '',
            turno: conservaTurno ? data.turno : '',
        });
    };

    /** Con otra modalidad cambia la oferta: se conservan la sede y la carrera si la nueva modalidad las ofrece. */
    const conOfertaDe = (datos: Datos): Datos => {
        const sede = sedesDe(datos.modalidad).find((opcion) => opcion.valor === datos.sede);
        const conservaCarrera = sede?.carreras.some((carrera) => carrera.valor === datos.carrera) ?? false;

        return {
            ...datos,
            sede: sede ? datos.sede : '',
            carrera: conservaCarrera ? datos.carrera : '',
            turno: sede ? datos.turno : '',
        };
    };

    const cambiarModalidad = (modalidad: string): void => formulario.setData(conOfertaDe({ ...data, modalidad }));

    /** Al corregir el año de egreso se propone la modalidad que le corresponde. */
    const cambiarAnio = (anio: string): void => {
        const nueva = sugeridaPara(anio);

        formulario.setData(
            nueva === undefined || nueva.valor === data.modalidad
                ? { ...data, anio_egreso: anio }
                : conOfertaDe({ ...data, anio_egreso: anio, modalidad: nueva.valor }),
        );
    };

    const confirmar = (): void => {
        formulario.put(postulacion.url(inscripcion.id), {
            preserveScroll: true,
            onError: (errores) => {
                if (errores.anio_egreso || errores.modalidad || errores.sede || errores.carrera || errores.turno) {
                    setConfirmando(false);
                }
            },
        });
    };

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
                        DNI <span className="font-mono">{inscripcion.documento}</span> · Proceso {inscripcion.proceso} ·{' '}
                        {inscripcion.modalidad}
                    </p>
                </div>
                <Button variant="outline" asChild>
                    <Enlace href={detalle.url(inscripcion.id)}>
                        <ArrowLeft className="size-4.5" />
                        Volver al detalle
                    </Enlace>
                </Button>
            </div>

            <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
                <Panel
                    titulo="Nueva postulación"
                    descripcion="Cambie solo lo que corresponda. Antes de guardar se le pedirá confirmar y escribir el motivo."
                >
                    <div className="space-y-5">
                        <div className="grid gap-5 sm:grid-cols-[minmax(0,11rem)_minmax(0,1fr)]">
                            <CampoTexto
                                etiqueta="Año de egreso"
                                inputMode="numeric"
                                maxLength={4}
                                value={data.anio_egreso}
                                onChange={(evento) => cambiarAnio(evento.target.value.replace(/\D/g, ''))}
                                error={formulario.errors.anio_egreso}
                                ayuda={`Año en que terminó o terminará la secundaria (hasta ${anioEgresoMaximo}).`}
                                requerido
                            />
                            <CampoSelect
                                etiqueta="Modalidad"
                                value={data.modalidad}
                                onChange={(evento) => cambiarModalidad(evento.target.value)}
                                error={formulario.errors.modalidad}
                                ayuda={
                                    sugerida
                                        ? `Según el año de egreso ${data.anio_egreso} corresponde ${sugerida.nombre}. Puede elegir otra si el caso lo amerita.`
                                        : undefined
                                }
                                requerido
                            >
                                <option value="">Seleccione una modalidad</option>
                                {modalidades.map((modalidad) => (
                                    <option key={modalidad.valor} value={modalidad.valor}>
                                        {modalidad.nombre}
                                    </option>
                                ))}
                            </CampoSelect>
                        </div>
                        {elegidaAMano && (
                            <Aviso tono="aviso" titulo="Modalidad elegida manualmente">
                                Por el año de egreso {data.anio_egreso} corresponde {sugerida?.nombre}. Se registrará
                                como {nombreModalidad(data.modalidad)}; las carreras disponibles son las de esa
                                modalidad.
                            </Aviso>
                        )}
                        {anioValido && anioMaximoOrdinario !== null && sugerida === undefined && (
                            <Aviso tono="aviso" titulo={`Sin modalidad para el año de egreso ${data.anio_egreso}`}>
                                No hay una modalidad habilitada en el proceso para ese año de egreso en esta inscripción
                                (el convenio solo admite egresados). Revise el año o elija la modalidad.
                            </Aviso>
                        )}
                        <CampoSelect
                            etiqueta="Sede"
                            value={data.sede}
                            onChange={(evento) => cambiarSede(evento.target.value)}
                            error={formulario.errors.sede}
                            requerido
                        >
                            <option value="">Seleccione una sede</option>
                            {sedesDe(data.modalidad).map((sede) => (
                                <option key={sede.valor} value={sede.valor}>
                                    {sede.nombre}
                                </option>
                            ))}
                        </CampoSelect>
                        <CampoSelect
                            etiqueta="Carrera"
                            value={data.carrera}
                            onChange={(evento) => formulario.setData('carrera', evento.target.value)}
                            error={formulario.errors.carrera}
                            ayuda={data.sede === '' ? 'Primero elija la sede.' : undefined}
                            disabled={data.sede === ''}
                            requerido
                        >
                            <option value="">Seleccione una carrera</option>
                            {carrerasDeSede(data.modalidad, data.sede).map((carrera) => (
                                <option key={carrera.valor} value={carrera.valor}>
                                    {carrera.nombre}
                                </option>
                            ))}
                        </CampoSelect>
                        <CampoSelect
                            etiqueta="Turno"
                            value={data.turno}
                            onChange={(evento) => formulario.setData('turno', evento.target.value)}
                            error={formulario.errors.turno}
                            ayuda={
                                data.sede === ''
                                    ? 'Primero elija la sede: cada sede tiene sus turnos.'
                                    : cambiaAula
                                      ? 'Al cambiar de turno o de sede se asigna un aula con cupo de la sede y el turno nuevos.'
                                      : undefined
                            }
                            disabled={data.sede === ''}
                            requerido
                        >
                            <option value="">Seleccione un turno</option>
                            {turnosDeSede(data.sede).map((turno) => (
                                <option
                                    key={turno.valor}
                                    value={turno.valor}
                                    disabled={!esTurnoActual(turno) && turno.libres === 0}
                                >
                                    {esTurnoActual(turno)
                                        ? `${turno.nombre} · actual`
                                        : `${turno.nombre} · ${turno.libres === 0 ? 'sin cupos' : `${turno.libres} cupos libres`}`}
                                </option>
                            ))}
                        </CampoSelect>

                        {carreraForzada && (
                            <Aviso tono="info" titulo="El cambio de carrera es sin costo">
                                {nombreModalidad(data.modalidad)} no ofrece {nombreCarrera(inscripcion.carrera)} en{' '}
                                {nombreSede(inscripcion.sede)}: la nueva carrera la impone la corrección de la
                                modalidad, así que no se cobra.
                            </Aviso>
                        )}

                        {cobrados.map((cambio) => {
                            const requisito = requisitos[cambio];

                            if (!requisito.disponible) {
                                return (
                                    <Aviso
                                        key={cambio}
                                        tono="peligro"
                                        titulo={`El ${nombresCambio[cambio]} no está habilitado`}
                                    >
                                        No hay una regla de pago vigente para el {nombresCambio[cambio]} en estas
                                        fechas. Configúrela en Reglas de pago con el concepto del cambio.
                                    </Aviso>
                                );
                            }

                            if (!pideCobro(cambio)) {
                                return (
                                    <Aviso key={cambio} tono="info" titulo={`El ${nombresCambio[cambio]} es sin costo`}>
                                        La regla vigente{requisito.hasta ? ` hasta el ${requisito.hasta}` : ''} no cobra
                                        este cambio.
                                    </Aviso>
                                );
                            }

                            const opciones = pagosPara(cambio);

                            return (
                                <div key={cambio} className="space-y-3">
                                    <CampoSelect
                                        etiqueta={`Pago del ${nombresCambio[cambio]}`}
                                        value={data[campoPago(cambio)]}
                                        onChange={(evento) =>
                                            formulario.setData(campoPago(cambio), evento.target.value)
                                        }
                                        error={formulario.errors[campoPago(cambio)]}
                                        ayuda={`${requisito.concepto ?? 'Regla vigente'}: ${soles(requisito.monto ?? 0)}${requisito.hasta ? `, hasta el ${requisito.hasta}` : ''}. Solo pagos libres del DNI del postulante.`}
                                        disabled={opciones.length === 0}
                                        requerido
                                    >
                                        <option value="">
                                            {opciones.length === 0
                                                ? 'Sin pagos libres que alcancen el monto'
                                                : 'Seleccione el pago'}
                                        </option>
                                        {opciones.map((pago) => (
                                            <option key={pago.id} value={String(pago.id)}>
                                                {`Op. ${pago.operacion ?? '—'} · ${soles(pago.monto)}${pago.fecha ? ` · ${pago.fecha}` : ''}`}
                                            </option>
                                        ))}
                                    </CampoSelect>
                                    {opciones.length === 0 && (
                                        <Aviso tono="aviso" titulo="Falta el pago del cambio">
                                            El postulante no tiene un pago libre de {soles(requisito.monto ?? 0)} o más.
                                            Importe el TXT del banco o registre el pago a mano en Pagos y vuelva a esta
                                            pantalla.
                                        </Aviso>
                                    )}
                                </div>
                            );
                        })}

                        {errorCambios && !confirmando && (
                            <Aviso tono="peligro" titulo="No se guardó el cambio">
                                {errorCambios}
                            </Aviso>
                        )}

                        <div className="flex flex-wrap justify-end gap-2.5 border-t border-zinc-200/70 pt-5 dark:border-white/[0.06]">
                            <Button variant="outline" asChild>
                                <Enlace href={detalle.url(inscripcion.id)}>Cancelar</Enlace>
                            </Button>
                            <Button
                                onClick={() => setConfirmando(true)}
                                disabled={cambios.length === 0 || !completo || !cobrosListos}
                            >
                                <Repeat className="size-4.5" />
                                Revisar y confirmar
                            </Button>
                        </div>
                    </div>
                </Panel>

                <Panel titulo="Postulación actual" className="xl:sticky xl:top-0">
                    <dl className="space-y-4 text-sm">
                        {[
                            ['Año de egreso', inscripcion.anioEgreso || 'Sin registrar'],
                            ['Modalidad', inscripcion.modalidad],
                            ['Sede', nombreSede(inscripcion.sede)],
                            ['Carrera', nombreCarrera(inscripcion.carrera)],
                            ['Turno', nombreTurno(inscripcion.turno)],
                            ['Aula', inscripcion.aula ?? 'Sin aula asignada'],
                        ].map(([etiqueta, valor]) => (
                            <div key={etiqueta} className="space-y-0.5">
                                <dt className="text-xs text-zinc-500 dark:text-zinc-400">{etiqueta}</dt>
                                <dd className="font-medium text-zinc-800 dark:text-zinc-100">{valor}</dd>
                            </div>
                        ))}
                    </dl>
                    <p className="mt-5 border-t border-zinc-200/70 pt-4 text-xs text-pretty text-zinc-500 dark:border-white/[0.06] dark:text-zinc-400">
                        Si corrige el año de egreso se propone la modalidad que le corresponde; corregir el año o la
                        modalidad no tiene costo. Los pagos registrados se mantienen; el cambio de carrera y el de turno
                        se cobran aparte según su regla de pago.
                    </p>
                </Panel>
            </div>

            <Dialog
                open={confirmando}
                onOpenChange={(abierto) => !abierto && !formulario.processing && setConfirmando(false)}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Confirmar cambio · {inscripcion.codigo}</DialogTitle>
                        <DialogDescription>
                            Revise los datos que van a cambiar. El cambio y su motivo quedan registrados en el historial
                            de la inscripción.
                        </DialogDescription>
                    </DialogHeader>

                    <ul className="divide-y divide-zinc-100 overflow-hidden rounded-xl border border-zinc-200/80 dark:divide-white/[0.05] dark:border-white/[0.08]">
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
                        {carreraForzada && (
                            <li className="grid gap-1.5 px-3.5 py-3 text-sm">
                                <span className="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                    Pago del cambio de carrera
                                </span>
                                <span className="font-medium text-zinc-900 dark:text-white">
                                    Sin costo: la nueva modalidad no ofrece la carrera anterior
                                </span>
                            </li>
                        )}
                        {cobrados.map((cambio) => (
                            <li key={`pago-${cambio}`} className="grid gap-1.5 px-3.5 py-3 text-sm">
                                <span className="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                    Pago del {nombresCambio[cambio]}
                                </span>
                                <span className="font-medium text-zinc-900 dark:text-white">{resumenPago(cambio)}</span>
                            </li>
                        ))}
                    </ul>

                    {cambiaModalidad && (
                        <Aviso tono="info" titulo="Cambia la modalidad">
                            La inscripción pasa a {nombreModalidad(data.modalidad)} con la carrera de su oferta. Los
                            pagos registrados se mantienen.
                        </Aviso>
                    )}

                    {cambiaAula && (
                        <Aviso tono="info" titulo="Se reasigna el aula">
                            Se libera {inscripcion.aula ? `el aula ${inscripcion.aula}` : 'el aula actual'} y se asigna
                            una con cupo de la sede y el turno nuevos.
                        </Aviso>
                    )}

                    <CampoArea
                        etiqueta="Motivo del cambio"
                        value={data.motivo}
                        onChange={(evento) => formulario.setData('motivo', evento.target.value)}
                        error={formulario.errors.motivo}
                        maxLength={500}
                        ayuda="Por ejemplo: solicitud del postulante con documento presentado. Mínimo 10 caracteres."
                        requerido
                    />

                    {errorCambios && (
                        <Aviso tono="peligro" titulo="No se guardó el cambio">
                            {errorCambios}
                        </Aviso>
                    )}

                    <p className="text-xs text-zinc-500 dark:text-zinc-400">
                        Después de guardar, vuelva a imprimir la ficha y el carnet.
                    </p>

                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setConfirmando(false)}
                            disabled={formulario.processing}
                        >
                            Cancelar
                        </Button>
                        <Button onClick={confirmar} disabled={formulario.processing}>
                            <CircleCheck className="size-4.5" />
                            {formulario.processing ? 'Guardando…' : 'Confirmar cambio'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

Editar.layout = {
    titulo: 'Editar postulación',
    subtitulo: 'Cambio de año de egreso, modalidad, sede, carrera o turno de una inscripción registrada.',
    icono: 'editarInscripcion',
    migas: [
        { titulo: 'Inicio', href: inicio.url() },
        { titulo: 'Inscripciones', href: index.url() },
        { titulo: 'Editar postulación' },
    ],
};
