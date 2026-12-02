import { router, usePage } from '@inertiajs/react';
import { ArrowRight, Megaphone } from '@keyline-icons/react/fill';
import { useState } from 'react';
import { Enlace } from '@/components/enlace';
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
import { index, vistas } from '@/routes/novedades';

/**
 * Aviso con las novedades de la versión actual. Sale una sola vez por usuario, la
 * primera vez que entra después de una actualización: al cerrarlo (o al abrir la
 * pantalla de novedades) queda como visto y no vuelve hasta la próxima versión.
 */
export function AvisoNovedades() {
    const { novedades } = usePage().props;
    const [cerrada, setCerrada] = useState<string | null>(null);

    if (novedades === null) {
        return null;
    }

    const cerrar = (): void => {
        setCerrada(novedades.version);
        router.post(vistas.url(), {}, { preserveScroll: true, preserveState: true, only: ['novedades'] });
    };

    return (
        <Dialog open={cerrada !== novedades.version} onOpenChange={(abierto) => !abierto && cerrar()}>
            <DialogContent className="gap-0 p-0 sm:max-w-xl">
                <DialogHeader className="flex flex-row items-start gap-3.5 space-y-0 p-5 pe-12 text-start sm:text-start">
                    <span className="bg-index-50 text-index-500 ring-index-50/50 dark:bg-index-500/10 dark:ring-index-500/5 flex size-10 shrink-0 items-center justify-center rounded-xl ring-4">
                        <Megaphone className="size-5" />
                    </span>
                    <div className="min-w-0 space-y-1">
                        <DialogTitle className="text-[15px] font-semibold text-zinc-900 dark:text-white">
                            Novedades de la versión {novedades.version}
                        </DialogTitle>
                        <DialogDescription className="text-sm text-pretty text-zinc-500 dark:text-zinc-400">
                            {novedades.fecha} · {novedades.resumen}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <ul className="scrollbar-fino max-h-[55vh] divide-y divide-zinc-100 overflow-y-auto border-t border-zinc-200/70 dark:divide-white/[0.05] dark:border-white/[0.06]">
                    {novedades.cambios.map((cambio) => (
                        <li key={cambio.titulo} className="space-y-1 px-5 py-3">
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <p className="text-sm font-medium text-zinc-900 dark:text-white">{cambio.titulo}</p>
                                {cambio.modulo && <Badge variant="secondary">{cambio.modulo}</Badge>}
                            </div>
                            <p className="text-[13px] text-pretty text-zinc-500 dark:text-zinc-400">
                                {cambio.descripcion}
                            </p>
                        </li>
                    ))}
                </ul>

                <DialogFooter className="gap-2 rounded-b-2xl border-t border-zinc-200/70 bg-zinc-50/70 px-5 py-3.5 dark:border-white/[0.06] dark:bg-white/[0.02]">
                    <Button variant="outline" size="sm" onClick={cerrar}>
                        Entendido
                    </Button>
                    <Button size="sm" asChild>
                        <Enlace href={index.url()} onClick={() => setCerrada(novedades.version)}>
                            Ver cómo usarlo
                            <ArrowRight />
                        </Enlace>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
