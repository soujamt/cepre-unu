import type { Exoneracion } from '@/components/aviso-exonerados';
import type { Opcion } from '@/types';

export type Formularios = {
    personaForm: Record<string, string | boolean>;
    generalForm: Record<string, string | number>;
    postulacionForm: Record<string, string>;
    pagoForm: Record<string, string | boolean>;
};

export type OpcionRegla = Opcion & { documento: string | null; concepto: string | null };

/** Convenio del proceso con una municipalidad; motivo dice por qué hoy no se puede inscribir. */
export type OpcionConvenio = Opcion & { inscritos: number; cupo: number; motivo: string | null };

export interface DatosAsistente {
    modoPublico: boolean;
    paso: number;
    pasos: { numero: number; titulo: string; descripcion: string }[];
    pagoValidado: boolean;
    tienePagoValidado: boolean;
    personaGuardada: boolean;
    /** Se pueden traer los datos registrados o de RENIEC (no en el portal sin costo). */
    puedeBuscarDatos: boolean;
    editandoInscripcion: boolean;
    busquedaPagoRealizada: boolean;
    confirmacionDatos: boolean;
    reniec: { mensaje: string; tipo: string } | null;
    origenDatosPersona: string | null;
    etiquetas: { ubigeoNacimiento: string; ubigeoDomicilio: string; colegio: string };
    formularios: Formularios;
    pagosSeleccionados: number[];
    proceso: { disponible: boolean; mensaje: string; nombre: string | null; apertura: string | null; cierre: string | null };
    inicioBloqueado: boolean;
    pago: {
        /** Modalidades que se validan con pagos. */
        reglas: OpcionRegla[];
        /** Modalidades de S/ 0 con documento (solo el personal). */
        reglasSinCosto: OpcionRegla[];
        /** Exoneraciones del proceso, para avisar en el portal que las inscribe el personal. */
        exoneraciones: Exoneracion[];
        sinPago: boolean;
        /** Alumno de un convenio con una municipalidad (solo el personal). */
        porConvenio: boolean;
        /** Convenios habilitados del proceso; en el portal, ninguno. */
        convenios: OpcionConvenio[];
        documentoRequerido: string | null;
        /** "constancia" o "resolución". */
        nombreDocumento: string | null;
        /** Se debe subir el documento escaneado. */
        pideArchivo: boolean;
        /** El proceso tiene código de autorización para continuar sin el documento emitido. */
        puedeDocumentoEnTramite: boolean;
        documentoEnTramite: boolean;
        /** Nombre del documento escaneado ya subido. */
        archivo: string | null;
        montoMinimo: number | null;
        /** Total de la modalidad: con menos, la inscripción queda NO APTO hasta completarlo. */
        montoTotal: number | null;
        montoMarcado: number;
        encontrados: { id: number; monto: number; operacion: string | null; fecha: string | null; ubicacion: string | null }[];
    };
    catalogos: {
        tiposDocumento: (Opcion & { longitudMinima: number | null; longitudMaxima: number | null })[];
        tipoDocumentoDni: string;
        estadosCiviles: Opcion[];
        paises: Opcion[];
        paisPeru: string;
        nacionalidades: Opcion[];
        identidadesEtnicas: Opcion[];
        lenguasNativas: Opcion[];
        lenguasExtranjeras: Opcion[];
        tiposDiscapacidad: Opcion[];
        tiposColegio: Opcion[];
        sexos: Opcion[];
        lenguasMaternas: Opcion[];
    };
    postulacion: {
        /** Modalidad con la que se registrará: la elegida por el personal o la sugerida. */
        modalidad: { valor: string; nombre: string; condicion: string | null } | null;
        /** La que corresponde al año de egreso. */
        sugerida: { valor: string; nombre: string } | null;
        puedeElegirModalidad: boolean;
        modalidades: Opcion[];
        sedes: Opcion[];
        carreras: Opcion[];
        turnos: Opcion[];
        /** Por convenio: la sede queda fija en la municipalidad. */
        convenio: { municipalidad: string; numero: string } | null;
        avisoConvenio: string | null;
    };
    foto: { puedeCambiar: boolean; actual: string | null };
    registrada?: {
        codigo: string;
        estado: string;
        proceso: string | null;
        sede: string | null;
        carrera: string | null;
        turno: string | null;
        aula: string | null;
        documentos: { ficha: string; carnet?: string | null };
        /** "constancia" o "resolución" que el personal debe verificar. */
        documento: string | null;
    } | null;
}

export interface PreguntaAsistente {
    titulo: string;
    mensaje: string;
    textoConfirmar: string;
    textoCancelar: string;
    confirmar: string | null;
    cancelar: string | null;
}

export type ValorCampo = string | number | boolean | null;

export type Cambio = { ruta: string; valor: ValorCampo };
