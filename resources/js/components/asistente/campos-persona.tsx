import type { ComponentProps } from 'react';
import { CampoArea, CampoSelect, CampoTexto } from '@/components/campo';
import { Combobox } from '@/components/combobox';
import { Interruptor, Opciones, Seccion, opcionesBuscables } from '@/components/asistente/comunes';
import type { DatosAsistente } from '@/components/asistente/tipos';
import { buscarUbigeos } from '@/lib/busquedas';

/** Catálogos del formulario de la persona (los mismos en el asistente y en la corrección). */
export type CatalogosPersona = Omit<DatosAsistente['catalogos'], 'tiposColegio'>;

export type EtiquetasUbigeo = { ubigeoNacimiento: string; ubigeoDomicilio: string };

interface PropsCamposPersona {
    valores: Record<string, string | boolean>;
    catalogos: CatalogosPersona;
    /** Error de cada campo, por su nombre (sin "personaForm."). */
    errores: Record<string, string | undefined>;
    etiquetas: EtiquetasUbigeo;
    /** vivo: el asistente lo envía al servidor en el momento (interruptores y lengua materna). */
    alCambiar: (campo: string, valor: string | boolean, vivo?: boolean) => void;
    alCambiarEtiqueta: (clave: keyof EtiquetasUbigeo, texto: string) => void;
}

/**
 * Datos personales del postulante, salvo el documento: apellidos y nombres, nacimiento,
 * domicilio, contacto y perfil complementario.
 */
export function CamposPersona({
    valores,
    catalogos,
    errores,
    etiquetas,
    alCambiar,
    alCambiarEtiqueta,
}: PropsCamposPersona) {
    const texto = (campo: string): string => String(valores[campo] ?? '');
    const bandera = (campo: string): boolean => valores[campo] === true;
    const campo = (nombre: string, etiqueta: string, propiedades: Partial<ComponentProps<typeof CampoTexto>> = {}) => (
        <CampoTexto
            etiqueta={etiqueta}
            value={texto(nombre)}
            onChange={(evento) => alCambiar(nombre, evento.target.value)}
            error={errores[nombre]}
            {...propiedades}
        />
    );

    return (
        <>
            <Seccion titulo="Datos personales" descripcion="Apellidos, nombres, nacimiento, sexo y estado civil.">
                <div className="flex flex-wrap gap-6">
                    <Interruptor
                        etiqueta="Solo un apellido"
                        marcado={bandera('solo_un_apellido')}
                        alCambiar={(valor) => alCambiar('solo_un_apellido', valor, true)}
                    />
                    <Interruptor
                        etiqueta="Tiene apellido de casado(a)"
                        marcado={bandera('tiene_apellido_casada')}
                        alCambiar={(valor) => alCambiar('tiene_apellido_casada', valor, true)}
                    />
                </div>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {campo('apellido_paterno', 'Primer apellido', { requerido: true })}
                    {!bandera('solo_un_apellido') && campo('apellido_materno', 'Segundo apellido', { requerido: true })}
                    {bandera('tiene_apellido_casada') &&
                        campo('apellido_casada', 'Apellido de casado(a)', { requerido: true })}
                </div>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {campo('nombres', 'Nombres', { requerido: true, className: 'lg:col-span-2' })}
                    {campo('fecha_nacimiento', 'Fecha nacimiento', { type: 'date', requerido: true })}
                    <CampoSelect
                        etiqueta="Sexo"
                        value={texto('sexo')}
                        onChange={(evento) => alCambiar('sexo', evento.target.value)}
                        error={errores.sexo}
                        requerido
                    >
                        <Opciones opciones={catalogos.sexos} vacio="Seleccionar sexo" />
                    </CampoSelect>
                    <CampoSelect
                        etiqueta="Estado civil"
                        value={texto('id_estado_civil')}
                        onChange={(evento) => alCambiar('id_estado_civil', evento.target.value)}
                        error={errores.id_estado_civil}
                        requerido
                    >
                        <Opciones opciones={catalogos.estadosCiviles} vacio="Seleccionar estado civil" />
                    </CampoSelect>
                </div>
            </Seccion>

            <Seccion titulo="Nacimiento, domicilio y contacto">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Combobox
                        etiqueta="País nacimiento"
                        valor={texto('id_pais_nacimiento')}
                        alCambiar={(valor) => alCambiar('id_pais_nacimiento', valor)}
                        opciones={opcionesBuscables(catalogos.paises, (pais) => pais.valor === catalogos.paisPeru)}
                        placeholderBusqueda="Buscar país…"
                        textoVacio="No hay países con ese nombre."
                        error={errores.id_pais_nacimiento}
                        requerido
                    />
                    <Combobox
                        etiqueta="Nacionalidad"
                        valor={texto('id_nacionalidad')}
                        alCambiar={(valor) => alCambiar('id_nacionalidad', valor)}
                        opciones={opcionesBuscables(
                            catalogos.nacionalidades,
                            (nacionalidad) => nacionalidad.nombre === 'PERUANA',
                        )}
                        placeholderBusqueda="Buscar nacionalidad…"
                        textoVacio="No hay nacionalidades con ese nombre."
                        error={errores.id_nacionalidad}
                        requerido
                    />
                    <Combobox
                        etiqueta="Ubigeo nacimiento"
                        valor={texto('id_ubigeo_nacimiento')}
                        alCambiar={(valor, opcion) => {
                            alCambiarEtiqueta('ubigeoNacimiento', opcion?.etiqueta ?? '');
                            alCambiar('id_ubigeo_nacimiento', valor);
                        }}
                        buscar={buscarUbigeos}
                        etiquetaSeleccionada={etiquetas.ubigeoNacimiento}
                        placeholderBusqueda="Distrito, provincia o código…"
                        error={errores.id_ubigeo_nacimiento}
                        requerido
                    />
                    <Combobox
                        etiqueta="Ubigeo domicilio"
                        valor={texto('id_ubigeo_domicilio')}
                        alCambiar={(valor, opcion) => {
                            alCambiarEtiqueta('ubigeoDomicilio', opcion?.etiqueta ?? '');
                            alCambiar('id_ubigeo_domicilio', valor);
                        }}
                        buscar={buscarUbigeos}
                        etiquetaSeleccionada={etiquetas.ubigeoDomicilio}
                        placeholderBusqueda="Distrito, provincia o código…"
                        error={errores.id_ubigeo_domicilio}
                        requerido
                    />
                </div>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {campo('direccion', 'Dirección', { requerido: true, className: 'lg:col-span-3' })}
                    {campo('correo_electronico', 'Correo electrónico', { type: 'email', requerido: true })}
                    {campo('celular', 'Celular', { inputMode: 'numeric', maxLength: 9, requerido: true })}
                    {campo('telefono', 'Teléfono', { inputMode: 'numeric' })}
                    {campo('nombre_apoderado', 'Nombre completo del apoderado', {
                        requerido: true,
                        className: 'lg:col-span-2',
                    })}
                    {campo('celular_apoderado', 'Celular del apoderado', {
                        inputMode: 'numeric',
                        maxLength: 9,
                        requerido: true,
                    })}
                </div>
            </Seccion>

            <Seccion titulo="Perfil complementario" descripcion="Discapacidad, identidad étnica y lengua materna.">
                <Interruptor
                    etiqueta="Tiene discapacidad"
                    marcado={bandera('discapacidad')}
                    alCambiar={(valor) => alCambiar('discapacidad', valor, true)}
                />
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {bandera('discapacidad') && (
                        <CampoSelect
                            etiqueta="Tipo discapacidad"
                            value={texto('id_tipo_discapacidad')}
                            onChange={(evento) => alCambiar('id_tipo_discapacidad', evento.target.value)}
                            error={errores.id_tipo_discapacidad}
                            requerido
                        >
                            <Opciones opciones={catalogos.tiposDiscapacidad} vacio="Seleccionar tipo" />
                        </CampoSelect>
                    )}
                    <CampoSelect
                        etiqueta="Identidad étnica"
                        value={texto('id_identidad_etnica')}
                        onChange={(evento) => alCambiar('id_identidad_etnica', evento.target.value)}
                        error={errores.id_identidad_etnica}
                    >
                        <Opciones opciones={catalogos.identidadesEtnicas} vacio="Seleccionar identidad" />
                    </CampoSelect>
                    <CampoSelect
                        etiqueta="Lengua materna"
                        value={texto('tipo_lengua_materna')}
                        onChange={(evento) => alCambiar('tipo_lengua_materna', evento.target.value, true)}
                        error={errores.tipo_lengua_materna}
                        requerido
                    >
                        <Opciones opciones={catalogos.lenguasMaternas} vacio="Seleccionar tipo" />
                    </CampoSelect>
                    {texto('tipo_lengua_materna') === 'NATIVA' && (
                        <CampoSelect
                            etiqueta="Lengua nativa"
                            value={texto('id_lengua_nativa')}
                            onChange={(evento) => alCambiar('id_lengua_nativa', evento.target.value)}
                            error={errores.id_lengua_nativa}
                            requerido
                        >
                            <Opciones opciones={catalogos.lenguasNativas} vacio="Seleccionar lengua" />
                        </CampoSelect>
                    )}
                    {texto('tipo_lengua_materna') === 'EXTRANJERA' && (
                        <CampoSelect
                            etiqueta="Lengua extranjera"
                            value={texto('id_lengua_extranjera')}
                            onChange={(evento) => alCambiar('id_lengua_extranjera', evento.target.value)}
                            error={errores.id_lengua_extranjera}
                            requerido
                        >
                            <Opciones opciones={catalogos.lenguasExtranjeras} vacio="Seleccionar lengua" />
                        </CampoSelect>
                    )}
                </div>
                <CampoArea
                    etiqueta="Observación"
                    value={texto('observacion')}
                    onChange={(evento) => alCambiar('observacion', evento.target.value)}
                    error={errores.observacion}
                />
            </Seccion>
        </>
    );
}
