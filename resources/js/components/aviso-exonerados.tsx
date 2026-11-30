import { BadgePercent } from '@keyline-icons/react/fill';
import { Aviso } from '@/components/aviso';

export interface Exoneracion {
    concepto: string;
    /** "constancia" o "resolución". */
    documento: string;
}

/** ["A", "B", "C"] → "A, B o C". */
const enLista = (textos: string[]): string => (textos.length <= 1 ? (textos[0] ?? '') : `${textos.slice(0, -1).join(', ')} o ${textos[textos.length - 1]}`);

/**
 * Los exonerados (como Parentesco UNU) se inscriben en línea con "Sin costo" y suben su
 * documento escaneado; la inscripción queda en revisión hasta que el personal verifica el
 * original. Si no se verifica, se anula.
 */
export function AvisoExonerados({ exoneraciones, className }: { exoneraciones: Exoneracion[]; className?: string }) {
    if (exoneraciones.length === 0) {
        return null;
    }

    const documentos = [...new Set(exoneraciones.map((exoneracion) => exoneracion.documento))];

    return (
        <Aviso tono="info" icono={BadgePercent} titulo={`¿Es exonerado por ${enLista(exoneraciones.map((exoneracion) => exoneracion.concepto))}?`} className={className}>
            No necesita pagar: en Inscribirme elija «Sin costo», ingrese el N° de su {enLista(documentos)} y súbala escaneada (PDF o foto). El personal administrativo del CEPRE-UNU verificará el documento original; si no
            se verifica, su inscripción será anulada.
        </Aviso>
    );
}
