import { Clock, FileSpreadsheet } from '@keyline-icons/react/fill';
import { CampoTexto } from '@/components/campo';
import { ListadoCatalogo } from '@/components/listado-catalogo';
import { useCatalogo } from '@/hooks/use-catalogo';
import { usePermiso } from '@/hooks/use-permiso';
import { inicio } from '@/routes';
import { destroy, estado, estudiantes, index, store, update } from '@/routes/turnos';
import type { FiltrosCatalogo, Paginado, Registro } from '@/types';

interface Turno {
    id: number;
    codigo: string;
    nombre: string;
    /** Nombre con el horario, por ejemplo "MAÑANA (07:00 am - 12:00 pm)". */
    descripcion: string;
    horaInicio: string;
    horaFin: string;
    /** Aulas y estudiantes del turno en el proceso actual. */
    aulas: number;
    estudiantes: number;
    estado: string;
    registro: Registro | null;
}

export default function Turnos({ turnos, filtros, proceso }: { turnos: Paginado<Turno>; filtros: FiltrosCatalogo; proceso: string | null }) {
    const puede = usePermiso();
    const { formulario, control } = useCatalogo({
        vacio: { codigo: '', nombre: '', hora_inicio: '', hora_fin: '' },
        aFormulario: (turno: Turno) => ({ codigo: turno.codigo, nombre: turno.nombre, hora_inicio: turno.horaInicio, hora_fin: turno.horaFin }),
        idDe: (turno) => turno.id,
        nombreDe: (turno) => turno.nombre,
        rutas: { store, update, estado, destroy },
        titulos: { nuevo: 'Nuevo turno', editar: 'Editar turno', entidad: 'el turno' },
    });

    return (
        <ListadoCatalogo
            permiso="turno"
            paginado={turnos}
            filtros={filtros}
            catalogo={control}
            placeholderBusqueda="Buscar por código o nombre"
            vacio={{ icono: Clock, titulo: 'No se encontraron turnos registrados.' }}
            columnas={[
                { clave: 'codigo', titulo: 'Código', className: 'w-28', celda: (turno) => <span className="font-mono text-xs font-medium text-zinc-600 dark:text-zinc-300">{turno.codigo}</span> },
                { clave: 'nombre', titulo: 'Nombre', className: 'min-w-56 whitespace-normal font-medium text-zinc-800 dark:text-zinc-100', celda: (turno) => turno.descripcion },
                { clave: 'aulas', titulo: proceso ? `Aulas ${proceso}` : 'Aulas', className: 'w-28 tabular-nums', celda: (turno) => turno.aulas },
                { clave: 'estudiantes', titulo: 'Estudiantes', className: 'w-28 tabular-nums', celda: (turno) => turno.estudiantes },
            ]}
            accionesExtra={(turno) => [
                {
                    etiqueta: 'Lista de estudiantes por aula (Excel)',
                    icono: FileSpreadsheet,
                    visible: proceso !== null && turno.aulas > 0 && puede('inscripcion_indice'),
                    alSeleccionar: () => window.location.assign(estudiantes.url(turno.id)),
                },
            ]}
            campos={
                <>
                    <CampoTexto
                        etiqueta="Código"
                        value={formulario.data.codigo}
                        onChange={(evento) => formulario.setData('codigo', evento.target.value)}
                        error={formulario.errors.codigo}
                        maxLength={20}
                        requerido
                    />
                    <CampoTexto
                        etiqueta="Nombre"
                        value={formulario.data.nombre}
                        onChange={(evento) => formulario.setData('nombre', evento.target.value)}
                        error={formulario.errors.nombre}
                        requerido
                    />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <CampoTexto
                            etiqueta="Hora de inicio"
                            type="time"
                            value={formulario.data.hora_inicio}
                            onChange={(evento) => formulario.setData('hora_inicio', evento.target.value)}
                            error={formulario.errors.hora_inicio}
                        />
                        <CampoTexto
                            etiqueta="Hora de fin"
                            type="time"
                            value={formulario.data.hora_fin}
                            onChange={(evento) => formulario.setData('hora_fin', evento.target.value)}
                            error={formulario.errors.hora_fin}
                        />
                    </div>
                </>
            }
        />
    );
}

Turnos.layout = {
    titulo: 'Turnos',
    subtitulo: 'Turnos de clase con su horario; se asignan a las aulas de cada proceso.',
    icono: 'turnos',
    migas: [{ titulo: 'Inicio', href: inicio.url() }, { titulo: 'Mantenedores' }, { titulo: 'Turnos', href: index.url() }],
};
