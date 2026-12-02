/**
 * Como en el sistema anterior, la inscripción ACTIVA se muestra APTO y la PENDIENTE,
 * NO APTO. Por dentro (filtros, rutas, reglas) se siguen usando ACTIVO y PENDIENTE.
 */
export const nombresEstadoInscripcion: Record<string, string> = { ACTIVO: 'APTO', PENDIENTE: 'NO APTO', ANULADO: 'ANULADO' };

/** Nombres para el filtro por estado. */
export const etiquetasFiltroInscripcion: Record<string, string> = { ACTIVO: 'Apto', PENDIENTE: 'No apto', ANULADO: 'Anulado' };

export const nombreEstadoInscripcion = (estado: string): string => nombresEstadoInscripcion[estado] ?? estado;
