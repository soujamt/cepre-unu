import { MapPin } from '@keyline-icons/react/fill';
import { useState } from 'react';
import { CampoArea, CampoSelect, CampoTexto } from '@/components/campo';
import { Combobox } from '@/components/combobox';
import { ListadoCatalogo } from '@/components/listado-catalogo';
import { Badge } from '@/components/ui/badge';
import { useCatalogo } from '@/hooks/use-catalogo';
import { buscarUbigeos } from '@/lib/busquedas';
import { inicio } from '@/routes';
import { destroy, estado, index, store, update } from '@/routes/sedes';
import type { FiltrosCatalogo, Opcion, Paginado, Registro } from '@/types';

interface Sede {
    id: number;
    codigo: string;
    /** Dos dígitos del número de registro de sus inscripciones. */
    numero: number;
    nombre: string;
    /** SEDE, FILIAL o CONVENIO (municipalidad con convenio). */
    tipo: string;
    direccion: string | null;
    ubigeo: { codigo: string; etiqueta: string; distrito: string; provinciaDepartamento: string } | null;
    /** Inscripciones no anuladas en la sede. */
    inscritos: number;
    estado: string;
    registro: Registro | null;
}

interface PropsSedes {
    sedes: Paginado<Sede>;
    filtros: FiltrosCatalogo;
    tipos: Opcion[];
    /** Número libre que se propone para una sede nueva. */
    siguienteNumero: number;
}

/** Color de cada tipo de sede. */
const varianteTipo: Record<string, 'secondary' | 'info' | 'aviso'> = {
    SEDE: 'secondary',
    FILIAL: 'info',
    CONVENIO: 'aviso',
};

const numeroConCeros = (numero: number): string => String(numero).padStart(2, '0');

export default function Sedes({ sedes, filtros, tipos, siguienteNumero }: PropsSedes) {
    const [etiquetaUbigeo, setEtiquetaUbigeo] = useState('');
    const { formulario, control } = useCatalogo({
        vacio: { codigo: '', numero: String(siguienteNumero), nombre: '', tipo: 'SEDE', id_ubigeo: '', direccion: '' },
        aFormulario: (sede: Sede) => ({
            codigo: sede.codigo,
            numero: String(sede.numero),
            nombre: sede.nombre,
            tipo: sede.tipo,
            id_ubigeo: sede.ubigeo?.codigo ?? '',
            direccion: sede.direccion ?? '',
        }),
        idDe: (sede) => sede.id,
        nombreDe: (sede) => sede.nombre,
        rutas: { store, update, estado, destroy },
        titulos: { nuevo: 'Nueva sede', editar: 'Editar sede', entidad: 'la sede' },
        alAbrir: (sede) => setEtiquetaUbigeo(sede?.ubigeo?.etiqueta ?? ''),
    });

    return (
        <ListadoCatalogo
            permiso="sede"
            paginado={sedes}
            filtros={filtros}
            catalogo={control}
            placeholderBusqueda="Buscar por código, nombre o dirección"
            vacio={{ icono: MapPin, titulo: 'No se encontraron sedes registradas.' }}
            columnas={[
                { clave: 'numero', titulo: 'N° reg.', className: 'w-20 tabular-nums', celda: (sede) => <span className="font-mono text-xs font-medium text-zinc-600 dark:text-zinc-300">{numeroConCeros(sede.numero)}</span> },
                { clave: 'codigo', titulo: 'Código', className: 'w-28', celda: (sede) => <span className="font-mono text-xs font-medium text-zinc-600 dark:text-zinc-300">{sede.codigo}</span> },
                { clave: 'nombre', titulo: 'Nombre', className: 'whitespace-normal font-medium text-zinc-800 dark:text-zinc-100', celda: (sede) => sede.nombre },
                { clave: 'tipo', titulo: 'Tipo', className: 'w-28', celda: (sede) => <Badge variant={varianteTipo[sede.tipo] ?? 'secondary'}>{sede.tipo}</Badge> },
                {
                    clave: 'ubicacion',
                    titulo: 'Ubicación',
                    className: 'whitespace-normal',
                    celda: (sede) => (
                        <>
                            {sede.ubigeo && (
                                <>
                                    <span className="block">{sede.ubigeo.distrito}</span>
                                    <span className="block text-xs text-zinc-400 dark:text-zinc-500">{sede.ubigeo.provinciaDepartamento}</span>
                                </>
                            )}
                            {sede.direccion && <span className="block text-xs text-zinc-400 dark:text-zinc-500">{sede.direccion}</span>}
                        </>
                    ),
                },
                { clave: 'inscritos', titulo: 'Inscritos', className: 'w-24 tabular-nums', celda: (sede) => sede.inscritos },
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
                        <CampoSelect
                            etiqueta="Tipo"
                            value={formulario.data.tipo}
                            onChange={(evento) => formulario.setData('tipo', evento.target.value)}
                            error={formulario.errors.tipo}
                            ayuda="Convenio: municipalidad con convenio."
                            requerido
                        >
                            {tipos.map((tipo) => (
                                <option key={tipo.valor} value={tipo.valor}>
                                    {tipo.nombre}
                                </option>
                            ))}
                        </CampoSelect>
                        <CampoTexto
                            etiqueta="N° para el registro"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={99}
                            value={formulario.data.numero}
                            onChange={(evento) => formulario.setData('numero', evento.target.value)}
                            error={formulario.errors.numero}
                            ayuda="Dos dígitos del N° de registro de sus inscripciones."
                            requerido
                        />
                    </div>
                    <Combobox
                        etiqueta="Ubigeo"
                        valor={formulario.data.id_ubigeo}
                        alCambiar={(valor, opcion) => {
                            formulario.setData('id_ubigeo', valor);
                            setEtiquetaUbigeo(opcion?.etiqueta ?? '');
                        }}
                        buscar={buscarUbigeos}
                        etiquetaSeleccionada={etiquetaUbigeo}
                        placeholderBusqueda="Distrito, provincia o código…"
                        error={formulario.errors.id_ubigeo}
                        requerido
                    />
                    <CampoArea
                        etiqueta="Dirección"
                        value={formulario.data.direccion}
                        onChange={(evento) => formulario.setData('direccion', evento.target.value)}
                        error={formulario.errors.direccion}
                        maxLength={255}
                    />
                </>
            }
        />
    );
}

Sedes.layout = {
    titulo: 'Sedes',
    subtitulo: 'Sedes, filiales y municipalidades con convenio donde se ofrecen las carreras y se registran inscripciones.',
    icono: 'sedes',
    migas: [{ titulo: 'Inicio', href: inicio.url() }, { titulo: 'Mantenedores' }, { titulo: 'Sedes', href: index.url() }],
};
