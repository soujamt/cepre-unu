import { ArrowRight, BadgePercent, CreditCard, Landmark, Search } from '@keyline-icons/react/fill';
import { Aviso } from '@/components/aviso';
import { CampoArchivo, CampoCasilla, CampoSelect, CampoTexto } from '@/components/campo';
import type { ControlAsistente } from '@/components/asistente/use-asistente';
import type { DatosAsistente, OpcionConvenio, OpcionRegla } from '@/components/asistente/tipos';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { etiquetaEscaneado, PESO_MAXIMO_DOCUMENTO_MB, TIPOS_DOCUMENTO_BENEFICIO } from '@/lib/documento-beneficio';
import { cn } from '@/lib/utils';

const soles = (monto: number): string => `S/ ${monto.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

type Tipo = 'pago' | 'sin_costo' | 'convenio';

/**
 * Con pago (lo normal), sin costo (exonerados con documento, como Parentesco UNU) o por
 * convenio con una municipalidad (solo el personal: paga la municipalidad).
 */
function TipoDeInscripcion({
    tipo,
    reglasSinCosto,
    convenios,
    alCambiar,
    deshabilitado,
}: {
    tipo: Tipo;
    reglasSinCosto: OpcionRegla[];
    convenios: OpcionConvenio[];
    alCambiar: (tipo: Tipo) => void;
    deshabilitado: boolean;
}) {
    const conceptos = reglasSinCosto.map((regla) => regla.concepto ?? regla.nombre).join(', ');
    const opciones = [
        { valor: 'pago' as const, titulo: 'Con pago', descripcion: 'Pago del banco (TXT) o registrado en Pagos.', Icono: CreditCard, visible: true },
        { valor: 'sin_costo' as const, titulo: 'Sin costo', descripcion: `Exonerados con documento: ${conceptos}.`, Icono: BadgePercent, visible: reglasSinCosto.length > 0 },
        { valor: 'convenio' as const, titulo: 'Por convenio', descripcion: 'Alumnos de una municipalidad con convenio: paga la municipalidad.', Icono: Landmark, visible: convenios.length > 0 },
    ].filter((opcion) => opcion.visible);

    return (
        <fieldset className="grid grid-cols-[repeat(auto-fit,minmax(12rem,1fr))] gap-3">
            <legend className="sr-only">Tipo de inscripción</legend>
            {opciones.map(({ valor, titulo, descripcion, Icono }) => {
                const activo = tipo === valor;

                return (
                    <label
                        key={titulo}
                        className={cn(
                            'flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-colors',
                            activo ? 'border-index-300 bg-index-50/50 dark:border-index-500/40 dark:bg-index-500/[0.07]' : 'border-zinc-200/80 hover:bg-zinc-50/80 dark:border-white/[0.08] dark:hover:bg-white/[0.03]',
                        )}
                    >
                        <input type="radio" name="tipo-inscripcion" className="accent-index-500 mt-0.5 size-4 shrink-0" checked={activo} onChange={() => alCambiar(valor)} disabled={deshabilitado} />
                        <span className="min-w-0 flex-1">
                            <span className="flex items-center gap-1.5 text-sm font-semibold text-zinc-900 dark:text-white">
                                <Icono className={cn('size-4', activo ? 'text-index-600 dark:text-index-300' : 'text-zinc-400 dark:text-zinc-500')} />
                                {titulo}
                            </span>
                            <span className="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{descripcion}</span>
                        </span>
                    </label>
                );
            })}
        </fieldset>
    );
}

export function PasoPago({ asistente, control, alSalir }: { asistente: DatosAsistente; control: ControlAsistente; alSalir: () => void }) {
    const { formularios, errores, cambiar, accion, marcarPago, subirDocumento, procesando } = control;
    const pago = formularios.pagoForm;
    const textoSalir = asistente.modoPublico ? 'Salir' : 'Volver al listado';

    if (!asistente.proceso.disponible) {
        return (
            <div className="space-y-4">
                <Aviso tono="aviso" titulo={asistente.proceso.mensaje}>
                    No se puede inscribir hasta que exista un proceso habilitado con carreras y modalidades activas.
                </Aviso>
                <Button variant="outline" onClick={alSalir}>
                    {textoSalir}
                </Button>
            </div>
        );
    }

    if (asistente.pago.reglas.length === 0 && asistente.pago.reglasSinCosto.length === 0 && asistente.pago.convenios.length === 0) {
        return (
            <div className="space-y-4">
                <Aviso tono="aviso" titulo="No hay modalidades de pago vigentes en el proceso activo.">
                    {asistente.modoPublico ? 'La inscripción en línea aún no está disponible. Consulte en el CEPRE-UNU.' : 'Registre las reglas de pago del proceso en Configuración académica › Reglas de pago.'}
                </Aviso>
                <Button variant="outline" onClick={alSalir}>
                    {textoSalir}
                </Button>
            </div>
        );
    }

    if (asistente.editandoInscripcion && asistente.tienePagoValidado) {
        return (
            <div className="space-y-4">
                <Aviso tono="exito" titulo={asistente.pago.porConvenio ? 'Esta inscripción es por convenio.' : 'Esta inscripción ya tiene su pago registrado.'}>
                    {asistente.pago.porConvenio ? 'Paga la municipalidad: no se registran pagos del alumno.' : 'Las cuotas siguientes se registran desde Inscripciones › Validar pagos.'}
                </Aviso>
                <Button onClick={() => accion('irPaso', 2)}>
                    Continuar con los datos
                    <ArrowRight className="size-4.5" />
                </Button>
            </div>
        );
    }

    const { montoMinimo, montoTotal, montoMarcado, sinPago, porConvenio, reglasSinCosto, convenios, documentoRequerido } = asistente.pago;
    const alcanza = montoMinimo !== null && montoMarcado >= montoMinimo;
    const quedaNoApto = alcanza && montoTotal !== null && montoMarcado < montoTotal;
    const tipo: Tipo = porConvenio ? 'convenio' : sinPago ? 'sin_costo' : 'pago';
    const convenioElegido = convenios.find((convenio) => convenio.valor === String(pago.id_convenio)) ?? null;

    const cambiarTipo = (nuevo: Tipo): void => {
        if (nuevo === 'convenio') {
            cambiar('pagoForm', 'por_convenio', true, true);
        } else {
            cambiar('pagoForm', 'sin_pago', nuevo === 'sin_costo', true);
        }
    };

    const campoDni = (
        <CampoTexto
            etiqueta="DNI / CE del postulante"
            inputMode="numeric"
            maxLength={12}
            autoComplete="off"
            value={String(pago.numero_documento)}
            onChange={(evento) => cambiar('pagoForm', 'numero_documento', evento.target.value.replace(/\D/g, ''))}
            onBlur={(evento) => evento.target.value !== asistente.formularios.pagoForm.numero_documento && cambiar('pagoForm', 'numero_documento', evento.target.value, true)}
            error={errores['pagoForm.numero_documento']}
            disabled={asistente.personaGuardada}
            requerido
        />
    );

    // N° de la constancia o resolución y, en el asistente del personal, el documento escaneado.
    const documentoEnTramite = asistente.pago.documentoEnTramite;
    const nombreDocumento = asistente.pago.nombreDocumento ?? 'documento';

    // N° y escaneado del documento o, si aún no se emite, el código del responsable de la matrícula.
    const camposDocumento = documentoRequerido && (
        <>
            {asistente.pago.puedeDocumentoEnTramite && (
                <CampoCasilla
                    etiqueta={`La ${nombreDocumento} aún no está emitida`}
                    descripcion="El responsable de la matrícula ingresa su código de autorización. La inscripción queda EN REVISIÓN hasta validar el documento."
                    marcado={documentoEnTramite}
                    alCambiar={(valor) => cambiar('pagoForm', 'documento_en_tramite', valor, true)}
                    className="sm:col-span-2"
                />
            )}
            {documentoEnTramite ? (
                <CampoTexto
                    etiqueta="Código de autorización"
                    type="password"
                    autoComplete="off"
                    value={String(pago.codigo_autorizacion ?? '')}
                    onChange={(evento) => cambiar('pagoForm', 'codigo_autorizacion', evento.target.value)}
                    error={errores['pagoForm.codigo_autorizacion']}
                    ayuda="Solo lo conoce el responsable de la matrícula."
                    className={sinPago ? undefined : 'sm:col-span-2'}
                    requerido
                />
            ) : (
                <>
                    <CampoTexto
                        etiqueta={documentoRequerido}
                        autoComplete="off"
                        value={String(pago.numero_documento_beneficio)}
                        onChange={(evento) => cambiar('pagoForm', 'numero_documento_beneficio', evento.target.value)}
                        error={errores['pagoForm.numero_documento_beneficio']}
                        ayuda={asistente.modoPublico ? `Muestre su ${nombreDocumento} original al personal administrativo: la revisará antes de aprobar su inscripción.` : undefined}
                        requerido
                    />
                    {asistente.pago.pideArchivo && (
                        <CampoArchivo
                            etiqueta={etiquetaEscaneado(asistente.pago.nombreDocumento)}
                            nombre={asistente.pago.archivo}
                            accept={TIPOS_DOCUMENTO_BENEFICIO}
                            pesoMaximoMb={PESO_MAXIMO_DOCUMENTO_MB}
                            alElegir={subirDocumento}
                            error={errores.documentoBeneficio}
                            ayuda="PDF, JPG o PNG de hasta 5 MB."
                            className={sinPago ? undefined : 'sm:col-span-2'}
                            disabled={procesando}
                            requerido
                        />
                    )}
                </>
            )}
        </>
    );

    return (
        <div className="space-y-6">
            {(reglasSinCosto.length > 0 || convenios.length > 0) && (
                <TipoDeInscripcion tipo={tipo} reglasSinCosto={reglasSinCosto} convenios={convenios} alCambiar={cambiarTipo} deshabilitado={procesando} />
            )}

            {porConvenio ? (
                <div className="space-y-4">
                    <p className="text-sm text-zinc-500 dark:text-zinc-400">
                        Proceso {asistente.proceso.nombre}. El alumno no paga: paga la municipalidad. Solo se inscribe en la modalidad ordinario, en las carreras y turnos del convenio.
                    </p>
                    <div className="grid gap-4 sm:grid-cols-2">
                        {campoDni}
                        <CampoSelect
                            etiqueta="Convenio"
                            value={String(pago.id_convenio)}
                            onChange={(evento) => cambiar('pagoForm', 'id_convenio', evento.target.value, true)}
                            error={errores['pagoForm.id_convenio']}
                            requerido
                        >
                            <option value="">Seleccionar convenio</option>
                            {convenios.map((convenio) => (
                                <option key={convenio.valor} value={convenio.valor}>
                                    {convenio.nombre} ({convenio.inscritos} de {convenio.cupo})
                                </option>
                            ))}
                        </CampoSelect>
                    </div>
                    {convenioElegido &&
                        (convenioElegido.motivo ? (
                            <Aviso tono="aviso" titulo="No se puede inscribir por este convenio">
                                {convenioElegido.motivo}
                            </Aviso>
                        ) : (
                            <>
                                <CampoCasilla
                                    etiqueta="Presentó los requisitos del convenio"
                                    descripcion="Certificado de estudios de 4.° y 5.° de secundaria en un colegio del distrito y constancia de morador."
                                    marcado={Boolean(pago.requisitos_convenio)}
                                    alCambiar={(valor) => cambiar('pagoForm', 'requisitos_convenio', valor)}
                                />
                                {pago.requisitos_convenio ? (
                                    <Aviso tono="info" titulo={`La inscripción quedará APTA · inscritos ${convenioElegido.inscritos} de ${convenioElegido.cupo}`}>
                                        No se crea un pago: lo paga la municipalidad.
                                    </Aviso>
                                ) : (
                                    <Aviso tono="aviso" titulo="La inscripción quedará NO APTA y EN REVISIÓN">
                                        Cuando el alumno presente los requisitos, verifíquelos y apruebe la revisión desde el detalle de la inscripción.
                                    </Aviso>
                                )}
                            </>
                        ))}
                </div>
            ) : sinPago ? (
                <div className="space-y-4">
                    <p className="text-sm text-zinc-500 dark:text-zinc-400">
                        Proceso {asistente.proceso.nombre}. Para postulantes exonerados, como los hijos de trabajadores de la UNU con constancia de RRHH. No necesitan un pago registrado.
                    </p>
                    <div className="grid gap-4 sm:grid-cols-2">
                        {campoDni}
                        <CampoSelect
                            etiqueta="Modalidad sin costo"
                            value={String(pago.id_regla_pago)}
                            onChange={(evento) => cambiar('pagoForm', 'id_regla_pago', evento.target.value, true)}
                            error={errores['pagoForm.id_regla_pago']}
                            requerido
                        >
                            <option value="">Seleccionar modalidad</option>
                            {reglasSinCosto.map((regla) => (
                                <option key={regla.valor} value={regla.valor}>
                                    {regla.nombre}
                                </option>
                            ))}
                        </CampoSelect>
                        {camposDocumento}
                    </div>
                    {documentoRequerido &&
                        (asistente.modoPublico || documentoEnTramite ? (
                            <Aviso tono="aviso" titulo={asistente.modoPublico ? 'Su inscripción quedará en revisión' : 'La inscripción quedará EN REVISIÓN'}>
                                El personal administrativo del CEPRE-UNU verificará la {nombreDocumento} original. Si no se verifica, la inscripción será anulada.
                            </Aviso>
                        ) : (
                            <Aviso tono="info" titulo="La inscripción quedará EXONERADA (S/ 0)">
                                Compruebe que el documento sea del postulante. Queda guardado en la inscripción como sustento.
                            </Aviso>
                        ))}
                </div>
            ) : (
                <>
                    <form
                        onSubmit={(evento) => {
                            evento.preventDefault();
                            accion('buscarPagosPasoPago');
                        }}
                        noValidate
                        className="space-y-4"
                    >
                        <p className="text-sm text-zinc-500 dark:text-zinc-400">
                            Proceso {asistente.proceso.nombre}.{' '}
                            {asistente.modoPublico
                                ? 'Use el DNI del postulante y el número de operación del voucher. Si pagó hoy, el pago puede tardar en aparecer.'
                                : 'El pago debe estar cargado desde el TXT del banco o registrado en Pagos.'}
                        </p>
                        <div className="grid gap-4 sm:grid-cols-[1fr_1fr_auto]">
                            {campoDni}
                            <CampoTexto
                                etiqueta="N° de operación"
                                inputMode="numeric"
                                autoComplete="off"
                                value={String(pago.numero_operacion)}
                                onChange={(evento) => cambiar('pagoForm', 'numero_operacion', evento.target.value.replace(/\D/g, ''))}
                                error={errores['pagoForm.numero_operacion']}
                                requerido
                            />
                            <Button type="submit" size="lg" disabled={procesando}>
                                <Search className="size-4.5" />
                                Verificar pago
                            </Button>
                        </div>
                    </form>

                    {errores.busquedaPago && (
                        <Aviso tono="aviso" titulo="No encontramos un pago libre con esos datos">
                            {errores.busquedaPago}
                        </Aviso>
                    )}

                    {asistente.busquedaPagoRealizada && (
                        <div className="space-y-5">
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-zinc-800 dark:text-zinc-100">Pagos libres del postulante</legend>
                                <p className="text-sm text-zinc-500 dark:text-zinc-400">Marque los pagos que se usan para esta inscripción; se suman para alcanzar el mínimo.</p>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {asistente.pago.encontrados.map((detalle) => {
                                        const marcado = asistente.pagosSeleccionados.includes(detalle.id);

                                        return (
                                            <label
                                                key={detalle.id}
                                                className={cn(
                                                    'flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 transition-colors',
                                                    marcado ? 'border-index-300 bg-index-50/50 dark:border-index-500/40 dark:bg-index-500/[0.07]' : 'border-zinc-200/80 dark:border-white/[0.08]',
                                                )}
                                            >
                                                <Checkbox checked={marcado} onCheckedChange={(valor) => marcarPago(detalle.id, valor === true)} />
                                                <span className="min-w-0 flex-1">
                                                    <span className="block text-sm font-semibold text-zinc-900 tabular-nums dark:text-white">{soles(detalle.monto)}</span>
                                                    <span className="block text-xs text-zinc-500 dark:text-zinc-400">
                                                        Op. <span className="font-mono">{detalle.operacion}</span> · {detalle.fecha} · {detalle.ubicacion}
                                                    </span>
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                            </fieldset>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <CampoSelect
                                    etiqueta="Modalidad de pago"
                                    value={String(pago.id_regla_pago)}
                                    onChange={(evento) => cambiar('pagoForm', 'id_regla_pago', evento.target.value, true)}
                                    error={errores['pagoForm.id_regla_pago']}
                                    requerido
                                >
                                    <option value="">Seleccionar modalidad de pago</option>
                                    {asistente.pago.reglas.map((regla) => (
                                        <option key={regla.valor} value={regla.valor}>
                                            {regla.nombre}
                                        </option>
                                    ))}
                                </CampoSelect>
                                {camposDocumento}
                            </div>

                            {documentoEnTramite && (
                                <Aviso tono="aviso" titulo="La inscripción quedará EN REVISIÓN">
                                    Hasta validar la {nombreDocumento}: el personal administrativo la sube con su N° en el detalle de la inscripción. Si no se verifica, la inscripción será anulada.
                                </Aviso>
                            )}

                            {montoMinimo !== null && (
                                <Aviso tono={alcanza ? 'exito' : 'aviso'} titulo={`Marcado ${soles(montoMarcado)} de un mínimo de ${soles(montoMinimo)}`}>
                                    {alcanza
                                        ? quedaNoApto
                                            ? `El pago alcanza para inscribir, pero la inscripción quedará NO APTO hasta completar ${soles(montoTotal)}.`
                                            : 'El pago alcanza para inscribir.'
                                        : `Falta ${soles(montoMinimo - montoMarcado)}. ${asistente.modoPublico ? 'Marque otro pago suyo o acérquese al CEPRE-UNU.' : 'Marque otro pago del postulante o registre el pago en Pagos.'}`}
                                </Aviso>
                            )}
                            {errores.pagosSeleccionados && <p className="text-sm text-red-600 dark:text-red-400">{errores.pagosSeleccionados}</p>}
                        </div>
                    )}
                </>
            )}

            <div className="flex flex-col-reverse gap-3 border-t border-zinc-100 pt-5 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.06]">
                <p className="text-xs text-zinc-500 dark:text-zinc-400">
                    {porConvenio
                        ? 'La sede queda fija en la municipalidad del convenio.'
                        : sinPago
                        ? asistente.modoPublico
                            ? 'Sin verificación de su constancia, la inscripción se anula.'
                            : 'El documento queda guardado al terminar la inscripción.'
                        : 'Los pagos quedan REGISTRADOS recién al terminar la inscripción.'}
                </p>
                <div className="flex gap-2.5">
                    <Button variant="outline" onClick={alSalir}>
                        Cancelar
                    </Button>
                    <Button onClick={() => accion('confirmarPasoPago')} disabled={procesando}>
                        Validar y continuar
                        <ArrowRight className="size-4.5" />
                    </Button>
                </div>
            </div>
        </div>
    );
}
