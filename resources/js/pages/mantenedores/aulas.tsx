import { Building, Link } from '@keyline-icons/react/fill';
import { CampoCasilla, CampoSelect, CampoTexto } from '@/components/campo';
import { FiltroLista } from '@/components/filtro-lista';
import { ListadoCatalogo } from '@/components/listado-catalogo';
import { Badge } from '@/components/ui/badge';
import { useCatalogo } from '@/hooks/use-catalogo';
import { inicio } from '@/routes';
import { destroy, estado, index, store, update } from '@/routes/mantenedor-aulas';
import type { FiltrosCatalogo, Opcion, Paginado, Registro } from '@/types';

interface Aula {
    id: number;
    nombre: string;
    idSede: number | null;
    sede: string | null;
    piso: string | null;
    lugar: string | null;
    /** Clases en línea: sin piso ni local, con el enlace de la clase. */
    virtual: boolean;
    enlace: string | null;
    orden: number;
    /** Asignaciones del aula en los procesos. */
    uso: number;
    estado: string;
    registro: Registro | null;
}

interface PropsAulas {
    aulas: Paginado<Aula>;
    filtros: FiltrosCatalogo;
    sedes: Opcion[];
    pisos: Opcion[];
    lugares: Opcion[];
}

/** Color de cada local, el mismo del sistema anterior. */
const claseLugar: Record<string, string> = {
    UNU: 'bg-sky-400/15 text-sky-800 dark:text-sky-300',
    UAP: 'bg-rose-400/15 text-rose-700 dark:text-rose-300',
};

export default function Aulas({ aulas, filtros, sedes, pisos, lugares }: PropsAulas) {
    const { formulario, control } = useCatalogo({
        vacio: { id_sede: sedes.length === 1 ? sedes[0].valor : '', nombre: '', virtual: false, piso: '', lugar: '', enlace: '', orden: '' },
        aFormulario: (aula: Aula) => ({
            id_sede: aula.idSede === null ? '' : String(aula.idSede),
            nombre: aula.nombre,
            virtual: aula.virtual,
            piso: aula.piso ?? '',
            lugar: aula.lugar ?? '',
            enlace: aula.enlace ?? '',
            orden: String(aula.orden),
        }),
        idDe: (aula) => aula.id,
        nombreDe: (aula) => aula.nombre,
        rutas: { store, update, estado, destroy },
        titulos: { nuevo: 'Nueva aula', editar: 'Editar aula', entidad: 'el aula' },
    });

    return (
        <ListadoCatalogo
            permiso="aula"
            paginado={aulas}
            filtros={filtros}
            catalogo={control}
            placeholderBusqueda="Buscar por nombre, piso o lugar"
            vacio={{ icono: Building, titulo: 'No se encontraron aulas registradas.' }}
            filtrosExtra={(cambiar, filtro) => (
                <FiltroLista valor={String(filtro.sede ?? '')} alCambiar={(sede) => cambiar({ sede }, true)} opciones={sedes} textoTodos="Todas las sedes" className="sm:w-52" />
            )}
            columnas={[
                { clave: 'nombre', titulo: 'Nombre', className: 'font-medium text-zinc-800 dark:text-zinc-100', celda: (aula) => aula.nombre },
                { clave: 'sede', titulo: 'Sede', className: 'whitespace-normal', celda: (aula) => aula.sede ?? '—' },
                { clave: 'piso', titulo: 'Piso', celda: (aula) => aula.piso ?? '—' },
                {
                    clave: 'lugar',
                    titulo: 'Lugar',
                    celda: (aula) =>
                        aula.virtual ? (
                            <span className="inline-flex items-center gap-2">
                                <Badge variant="info">VIRTUAL</Badge>
                                {aula.enlace && (
                                    <a href={aula.enlace} target="_blank" rel="noopener noreferrer" className="text-index-600 dark:text-index-300 inline-flex items-center gap-1 text-xs hover:underline">
                                        <Link className="size-3.5" />
                                        Enlace
                                    </a>
                                )}
                            </span>
                        ) : aula.lugar ? (
                            <Badge variant="secondary" className={claseLugar[aula.lugar]}>
                                {aula.lugar}
                            </Badge>
                        ) : (
                            '—'
                        ),
                },
                { clave: 'orden', titulo: 'Orden', className: 'w-20 tabular-nums', celda: (aula) => aula.orden },
                { clave: 'uso', titulo: 'Uso', className: 'w-24 tabular-nums', celda: (aula) => aula.uso },
            ]}
            campos={
                <>
                    <CampoSelect etiqueta="Sede" value={formulario.data.id_sede} onChange={(evento) => formulario.setData('id_sede', evento.target.value)} error={formulario.errors.id_sede} requerido>
                        <option value="">Seleccionar</option>
                        {sedes.map((sede) => (
                            <option key={sede.valor} value={sede.valor}>
                                {sede.nombre}
                            </option>
                        ))}
                    </CampoSelect>
                    <CampoTexto etiqueta="Nombre" value={formulario.data.nombre} onChange={(evento) => formulario.setData('nombre', evento.target.value)} error={formulario.errors.nombre} requerido />
                    <CampoCasilla
                        etiqueta="Aula virtual"
                        descripcion="Clases en línea: no tiene piso ni local, lleva el enlace de la clase."
                        marcado={formulario.data.virtual}
                        alCambiar={(valor) => formulario.setData('virtual', valor)}
                        error={formulario.errors.virtual}
                    />
                    {formulario.data.virtual ? (
                        <CampoTexto
                            etiqueta="Enlace de la clase"
                            type="url"
                            inputMode="url"
                            value={formulario.data.enlace}
                            onChange={(evento) => formulario.setData('enlace', evento.target.value)}
                            error={formulario.errors.enlace}
                            ayuda="Por ejemplo, el enlace de Google Meet o Zoom. Se puede agregar después."
                        />
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <CampoSelect etiqueta="Piso" value={formulario.data.piso} onChange={(evento) => formulario.setData('piso', evento.target.value)} error={formulario.errors.piso} requerido>
                                <option value="">Seleccionar</option>
                                {pisos.map((piso) => (
                                    <option key={piso.valor} value={piso.valor}>
                                        {piso.nombre}
                                    </option>
                                ))}
                            </CampoSelect>
                            <CampoSelect
                                etiqueta="Local"
                                value={formulario.data.lugar}
                                onChange={(evento) => formulario.setData('lugar', evento.target.value)}
                                error={formulario.errors.lugar}
                                ayuda="Solo para las aulas de Pucallpa."
                            >
                                <option value="">Ninguno</option>
                                {lugares.map((lugar) => (
                                    <option key={lugar.valor} value={lugar.valor}>
                                        {lugar.nombre}
                                    </option>
                                ))}
                            </CampoSelect>
                        </div>
                    )}
                    <CampoTexto
                        etiqueta="Orden"
                        type="number"
                        inputMode="numeric"
                        min={1}
                        value={formulario.data.orden}
                        onChange={(evento) => formulario.setData('orden', evento.target.value)}
                        error={formulario.errors.orden}
                        requerido
                    />
                </>
            }
        />
    );
}

Aulas.layout = {
    titulo: 'Aulas',
    subtitulo: 'Aulas de cada sede, por piso y local o virtuales con su enlace; se asignan a los turnos de cada proceso.',
    icono: 'aulas',
    migas: [{ titulo: 'Inicio', href: inicio.url() }, { titulo: 'Mantenedores' }, { titulo: 'Aulas', href: index.url() }],
};
