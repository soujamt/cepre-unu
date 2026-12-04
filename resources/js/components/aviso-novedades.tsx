import { router, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check, Megaphone } from '@keyline-icons/react/fill';
import { useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Enlace } from '@/components/enlace';
import { DetalleCambio } from '@/components/novedad';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { index, vistas } from '@/routes/novedades';

/**
 * Aviso con las novedades de la versión actual, como un recorrido: un cambio por vez,
 * con su captura y sus pasos. Sale una sola vez por usuario, la primera vez que entra
 * después de una actualización: al cerrarlo (o al abrir la pantalla de novedades)
 * queda como visto y no vuelve hasta la próxima versión.
 */
export function AvisoNovedades() {
    const { novedades } = usePage().props;
    const [cerrada, setCerrada] = useState<string | null>(null);
    const [posicion, setPosicion] = useState(0);
    const contenido = useRef<HTMLDivElement>(null);

    if (novedades === null || novedades.cambios.length === 0) {
        return null;
    }

    const total = novedades.cambios.length;
    const actual = Math.min(posicion, total - 1);
    const cambio = novedades.cambios[actual];
    const esUltimo = actual === total - 1;

    const cerrar = (): void => {
        setCerrada(novedades.version);
        router.post(vistas.url(), {}, { preserveScroll: true, preserveState: true, only: ['novedades'] });
    };

    /**
     * Cambia de novedad. Si el foco estaba en la captura o en un paso, ese elemento
     * desaparece con el cambio: el foco vuelve al aviso para seguir con las flechas.
     */
    const irA = (destino: number): void => {
        setPosicion(Math.max(0, Math.min(destino, total - 1)));
        requestAnimationFrame(() => {
            if (!contenido.current?.contains(document.activeElement)) {
                contenido.current?.focus();
            }
        });
    };

    const conTeclado = (evento: KeyboardEvent<HTMLDivElement>): void => {
        if (evento.key === 'ArrowRight' && !esUltimo) {
            irA(actual + 1);
        } else if (evento.key === 'ArrowLeft' && actual > 0) {
            irA(actual - 1);
        }
    };

    return (
        <Dialog open={cerrada !== novedades.version} onOpenChange={(abierto) => !abierto && cerrar()}>
            <DialogContent ref={contenido} className="gap-0 p-0 outline-none sm:max-w-3xl lg:max-w-4xl" onKeyDown={conTeclado}>
                <DialogHeader className="flex flex-row items-start gap-3.5 space-y-0 p-5 pe-12 text-start sm:text-start">
                    <span className="bg-index-50 text-index-500 ring-index-50/50 dark:bg-index-500/10 dark:ring-index-500/5 flex size-10 shrink-0 items-center justify-center rounded-xl ring-4">
                        <Megaphone className="size-5" />
                    </span>
                    <div className="min-w-0 space-y-1">
                        <DialogTitle className="text-[15px] font-semibold text-zinc-900 dark:text-white">
                            Novedades de la versión {novedades.version}
                        </DialogTitle>
                        <DialogDescription className="text-sm text-pretty text-zinc-500 dark:text-zinc-400">
                            {novedades.fecha} · {novedades.titulo}. Le mostramos lo nuevo, un cambio a la vez.
                        </DialogDescription>
                    </div>
                </DialogHeader>

                {total > 1 && (
                    <div className="flex gap-1 px-5 pb-3">
                        {novedades.cambios.map((item, indice) => (
                            <button
                                key={item.titulo}
                                type="button"
                                onClick={() => irA(indice)}
                                aria-label={`Ver el cambio ${indice + 1}: ${item.titulo}`}
                                aria-current={indice === actual ? 'step' : undefined}
                                className={cn(
                                    'h-1.5 flex-1 rounded-full transition-colors',
                                    indice === actual ? 'bg-index-500' : indice < actual ? 'bg-index-200 dark:bg-index-500/40' : 'bg-zinc-200 dark:bg-white/10',
                                )}
                            />
                        ))}
                    </div>
                )}

                <div className="scrollbar-fino max-h-[66vh] overflow-y-auto border-t border-zinc-200/70 px-5 py-4 dark:border-white/[0.06]" aria-live="polite">
                    <DetalleCambio
                        key={cambio.titulo}
                        cambio={cambio}
                        claseCaptura="max-h-[46vh] w-auto"
                        encabezado={
                            <div className="space-y-2">
                                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span className="text-xs font-medium text-zinc-500 tabular-nums dark:text-zinc-400">
                                        {actual + 1} de {total}
                                    </span>
                                    {cambio.modulo && <Badge variant="secondary">{cambio.modulo}</Badge>}
                                </div>
                                <div className="space-y-1">
                                    <h3 className="text-base font-semibold text-zinc-900 dark:text-white">{cambio.titulo}</h3>
                                    <p className="text-[13px] text-pretty text-zinc-600 dark:text-zinc-400">{cambio.descripcion}</p>
                                </div>
                            </div>
                        }
                    />
                </div>

                <DialogFooter className="flex-row items-center justify-between gap-2 rounded-b-2xl border-t border-zinc-200/70 bg-zinc-50/70 px-5 py-3.5 sm:justify-between dark:border-white/[0.06] dark:bg-white/[0.02]">
                    <Button variant="ghost" size="sm" asChild>
                        <Enlace href={index.url()} onClick={() => setCerrada(novedades.version)}>
                            Ver todas
                        </Enlace>
                    </Button>
                    <div className="flex gap-2">
                        {actual > 0 && (
                            <Button variant="outline" size="sm" onClick={() => irA(actual - 1)}>
                                <ArrowLeft />
                                Anterior
                            </Button>
                        )}
                        {esUltimo ? (
                            <Button size="sm" onClick={cerrar}>
                                <Check />
                                Entendido
                            </Button>
                        ) : (
                            <Button size="sm" onClick={() => irA(actual + 1)}>
                                Siguiente
                                <ArrowRight />
                            </Button>
                        )}
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
