import { IdCard, Search } from '@keyline-icons/react/fill';
import { Aviso } from '@/components/aviso';
import type { TonoAviso } from '@/components/aviso';
import { CampoSelect, CampoTexto } from '@/components/campo';
import { CamposPersona } from '@/components/asistente/campos-persona';
import { Opciones, PiePaso, Seccion } from '@/components/asistente/comunes';
import type { ControlAsistente } from '@/components/asistente/use-asistente';
import type { DatosAsistente } from '@/components/asistente/tipos';
import { Button } from '@/components/ui/button';

const tonosReniec: Record<string, TonoAviso> = { success: 'exito', warning: 'aviso', error: 'peligro', info: 'info' };

export function PasoPersonal({ asistente, control }: { asistente: DatosAsistente; control: ControlAsistente }) {
    const { formularios, etiquetas, errores, cambiar, cambiarEtiqueta, accion, procesando } = control;
    const persona = formularios.personaForm;
    const catalogos = asistente.catalogos;
    const texto = (campo: string): string => String(persona[campo] ?? '');
    const esDni = catalogos.tipoDocumentoDni !== '' && texto('id_tipo_documento') === catalogos.tipoDocumentoDni;
    /** Con la inscripción ya registrada, el documento se corrige desde su detalle (Corregir datos). */
    const documentoFijo = asistente.editandoInscripcion && !asistente.modoPublico;
    const erroresPersona = Object.fromEntries(Object.entries(errores).map(([clave, mensaje]) => [clave.replace(/^personaForm\./, ''), mensaje]));

    return (
        <div className="space-y-6">
            <Seccion titulo="Identificación" descripcion={
                    asistente.modoPublico
                        ? 'El número es el del pago validado. Con 8 dígitos se elige DNI; si es otro documento, cámbielo.'
                        : documentoFijo
                          ? 'La inscripción ya está registrada: para corregir el documento use «Corregir datos» en su detalle.'
                          : 'Seleccione el documento, registre el número y busque los datos cuando aplique.'
                }
            >
                <div className="grid gap-4 sm:grid-cols-[1fr_1fr_auto]">
                    <CampoSelect
                        etiqueta="Tipo documento"
                        value={texto('id_tipo_documento')}
                        onChange={(evento) => cambiar('personaForm', 'id_tipo_documento', evento.target.value, true)}
                        error={errores['personaForm.id_tipo_documento']}
                        disabled={documentoFijo}
                        requerido
                    >
                        <Opciones opciones={catalogos.tiposDocumento} vacio="Seleccionar tipo" />
                    </CampoSelect>
                    <CampoTexto
                        etiqueta="Número documento"
                        inputMode={esDni ? 'numeric' : 'text'}
                        maxLength={12}
                        value={texto('numero_documento')}
                        onChange={(evento) => cambiar('personaForm', 'numero_documento', evento.target.value)}
                        onBlur={(evento) => evento.target.value !== asistente.formularios.personaForm.numero_documento && cambiar('personaForm', 'numero_documento', evento.target.value, true)}
                        error={errores['personaForm.numero_documento']}
                        disabled={asistente.modoPublico || documentoFijo}
                        requerido
                    />
                    {asistente.puedeBuscarDatos && (
                        <Button size="lg" variant="outline" onClick={() => accion('buscarDatosPersona')} disabled={procesando}>
                            {esDni ? <IdCard className="size-4.5" /> : <Search className="size-4.5" />}
                            Buscar datos
                        </Button>
                    )}
                </div>
                {asistente.reniec && (
                    <Aviso tono={tonosReniec[asistente.reniec.tipo] ?? 'info'} titulo="Búsqueda de datos">
                        {asistente.reniec.mensaje}
                    </Aviso>
                )}
            </Seccion>

            <CamposPersona
                valores={persona}
                catalogos={catalogos}
                errores={erroresPersona}
                etiquetas={etiquetas}
                alCambiar={(campo, valor, vivo) => cambiar('personaForm', campo, valor, vivo)}
                alCambiarEtiqueta={cambiarEtiqueta}
            />

            <PiePaso alVolver={() => accion('irPasoAnterior')} textoAccion="Guardar y continuar" alAccion={() => accion('guardarPasoPersonal')} procesando={procesando} />
        </div>
    );
}
