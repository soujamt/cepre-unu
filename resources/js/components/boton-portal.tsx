import { Globe, SquareArrowOutUpRight } from '@keyline-icons/react/fill';
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { usePermiso } from '@/hooks/use-permiso';
import { portal } from '@/routes/publico';

/**
 * Abre el portal del postulante (página pública) en otra pestaña, como el "Ver sitio" de
 * otros paneles. Al pasar el mouse muestra la dirección completa, para escribirla en las
 * máquinas de inscripción de la oficina. Solo lo ve quien trabaja con inscripciones.
 */
export function BotonPortal() {
    const puede = usePermiso();

    if (!puede('inscripcion_indice') && !puede('inscripcion_crear')) {
        return null;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button variant="outline" size="sm" asChild>
                    <a href={portal.url()} target="_blank" rel="noopener" aria-label="Portal del postulante (se abre en otra pestaña)">
                        <Globe className="size-4" />
                        <span className="hidden sm:inline">Portal del postulante</span>
                        <SquareArrowOutUpRight className="size-3.5 text-zinc-400 dark:text-zinc-500" />
                    </a>
                </Button>
            </TooltipTrigger>
            <TooltipContent>{`${window.location.origin}${portal.url()}`}</TooltipContent>
        </Tooltip>
    );
}
