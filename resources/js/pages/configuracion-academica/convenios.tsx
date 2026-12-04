import { Landmark } from '@keyline-icons/react/fill';
import { Aviso } from '@/components/aviso';
import { CampoSelect, CampoTexto } from '@/components/campo';
import { ListadoCatalogo } from '@/components/listado-catalogo';
import { SelectorProceso } from '@/components/selector-proceso';
import type { OpcionProceso } from '@/components/selector-proceso';
import { useCatalogo } from '@/hooks/use-catalogo';
import { inicio } from '@/routes';
import { destroy, estado, index, store, update } from '@/routes/convenios';
import { index as sedes } from '@/routes/sedes';
import type { FiltrosCatalogo, Opcion, Paginado, Registro } from '@/types';

interface FormularioConvenio {
    id_proceso: string;
    id_sede: string;
    numero_convenio: string;
    cupo_maximo: string;
    fecha_inicio: string;
    fecha_fin: string;
}

interface Convenio {
    id: number;
    municipalidad: string | null;
    numero: string;
    cupo: number;
    /** Inscripciones no anuladas del convenio. */
    inscritos: number;
    inicio: string | null;
    fin: string | null;
    formulario: Omit<FormularioConvenio, 'id_proceso'>;
    estado: string;
    registro: Registro | null;
}

interface PropsConvenios {
    convenios: Paginado<Convenio>;
    filtros: FiltrosCatalogo;
    procesos: OpcionProceso[];
    proceso: { id: number; nombre: string; apertura: string | null; cierre: string | null } | null;
    /** Sedes de tipo convenio (municipalidades). */
    municipalidades: Opcion[];
}

export default function Convenios({ convenios, filtros, procesos, proceso, municipalidades }: PropsConvenios) {
    const idProceso = proceso === null ? '' : String(proceso.id);
    const { formulario, control } = useCatalogo({
        vacio: { id_proceso: idProceso, id_sede: '', numero_convenio: '', cupo_maximo: '100', fecha_inicio: '', fecha_fin: '' } as FormularioConvenio,
        aFormulario: (convenio: Convenio): FormularioConvenio => ({ ...convenio.formulario, id_proceso: idProceso }),
        idDe: (convenio) => convenio.id,
        nombreDe: (convenio) => convenio.municipalidad ?? 'Convenio',
        rutas: { store, update, estado, destroy },
        titulos: { nuevo: 'Nuevo convenio', editar: 'Editar convenio', entidad: 'el convenio' },
    });
    const datos = formulario.data;

    return (
        <div className="space-y-5">
            {municipalidades.length === 0 && (
                <Aviso tono="aviso" titulo="No hay municipalidades registradas">
                    Registre cada municipalidad en <a href={sedes.url()} className="font-medium underline">Sedes</a> con el tipo Convenio; luego regístrele sus aulas y su oferta de carreras.
                </Aviso>
            )}
            <ListadoCatalogo
                permiso="convenio"
                paginado={convenios}
                filtros={filtros}
                catalogo={control}
                textoNuevo="Nuevo convenio"
                placeholderBusqueda="Buscar por municipalidad o N° de convenio"
                vacio={{ icono: Landmark, titulo: proceso === null ? 'Seleccione un proceso.' : `El proceso ${proceso.nombre} no tiene convenios registrados.` }}
                filtrosExtra={() => <SelectorProceso procesos={procesos} valor={proceso?.id} consultaExtra={filtros.buscar ? { buscar: String(filtros.buscar) } : {}} />}
                columnas={[
                    { clave: 'municipalidad', titulo: 'Municipalidad', className: 'whitespace-normal font-medium text-zinc-800 dark:text-zinc-100', celda: (convenio) => convenio.municipalidad ?? '—' },
                    { clave: 'numero', titulo: 'N° de convenio', className: 'whitespace-normal', celda: (convenio) => convenio.numero },
                    {
                        clave: 'cupo',
                        titulo: 'Inscritos / cupo',
                        className: 'w-32 tabular-nums',
                        celda: (convenio) => (
                            <span className={convenio.inscritos >= convenio.cupo ? 'font-medium text-amber-600 dark:text-amber-400' : undefined}>
                                {convenio.inscritos} / {convenio.cupo}
                            </span>
                        ),
                    },
                    {
                        clave: 'fechas',
                        titulo: 'Inscripción',
                        className: 'whitespace-normal',
                        celda: (convenio) =>
                            convenio.inicio || convenio.fin ? (
                                <span className="tabular-nums">
                                    {convenio.inicio ?? '…'} al {convenio.fin ?? '…'}
                                </span>
                            ) : (
                                <span className="text-zinc-500 dark:text-zinc-400">Fechas del proceso</span>
                            ),
                    },
                ]}
                campos={
                    <>
                        <CampoTexto etiqueta="Proceso" value={proceso?.nombre ?? ''} disabled ayuda="Para otro proceso, elíjalo en la lista sobre la tabla." />
                        <CampoSelect
                            etiqueta="Municipalidad"
                            value={datos.id_sede}
                            onChange={(evento) => formulario.setData('id_sede', evento.target.value)}
                            error={formulario.errors.id_sede ?? formulario.errors.id_proceso}
                            ayuda="Sedes registradas con el tipo Convenio."
                            requerido
                        >
                            <option value="">Seleccionar municipalidad</option>
                            {municipalidades.map((municipalidad) => (
                                <option key={municipalidad.valor} value={municipalidad.valor}>
                                    {municipalidad.nombre}
                                </option>
                            ))}
                        </CampoSelect>
                        <CampoTexto
                            etiqueta="N° de convenio"
                            value={datos.numero_convenio}
                            onChange={(evento) => formulario.setData('numero_convenio', evento.target.value)}
                            error={formulario.errors.numero_convenio}
                            maxLength={100}
                            requerido
                        />
                        <CampoTexto
                            etiqueta="Cupo de alumnos"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            value={datos.cupo_maximo}
                            onChange={(evento) => formulario.setData('cupo_maximo', evento.target.value)}
                            error={formulario.errors.cupo_maximo}
                            ayuda="Con una adenda, aumente el cupo aquí."
                            requerido
                        />
                        <div className="grid gap-4 sm:grid-cols-2">
                            <CampoTexto
                                etiqueta="Inscripción desde"
                                type="date"
                                value={datos.fecha_inicio}
                                onChange={(evento) => formulario.setData('fecha_inicio', evento.target.value)}
                                error={formulario.errors.fecha_inicio}
                            />
                            <CampoTexto
                                etiqueta="Inscripción hasta"
                                type="date"
                                value={datos.fecha_fin}
                                onChange={(evento) => formulario.setData('fecha_fin', evento.target.value)}
                                error={formulario.errors.fecha_fin}
                            />
                        </div>
                        <p className="text-xs text-zinc-500 dark:text-zinc-400">Si deja las fechas vacías, el convenio inscribe en las fechas del proceso.</p>
                    </>
                }
            />
        </div>
    );
}

Convenios.layout = {
    titulo: 'Convenios',
    subtitulo: 'Convenios con municipalidades en cada proceso: N° del convenio, cupo de alumnos y fechas. Sus alumnos no pagan: paga la municipalidad.',
    icono: 'convenios',
    migas: [{ titulo: 'Inicio', href: inicio.url() }, { titulo: 'Configuración académica' }, { titulo: 'Convenios', href: index.url() }],
};
