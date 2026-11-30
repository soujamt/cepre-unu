/** Tipos de archivo del documento escaneado de un beneficio (constancia o resolución). */
export const TIPOS_DOCUMENTO_BENEFICIO = 'application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png';

/** Peso máximo del documento escaneado, el mismo que valida el servidor. */
export const PESO_MAXIMO_DOCUMENTO_MB = 5;

/** "constancia" → "Constancia escaneada". */
export const etiquetaEscaneado = (nombre: string | null | undefined): string => (nombre ? `${nombre.charAt(0).toUpperCase()}${nombre.slice(1)} escaneada` : 'Documento escaneado');
