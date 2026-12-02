import { ArrowRight } from '@keyline-icons/react/fill';
import { Enlace } from '@/components/enlace';
import { Panel } from '@/components/panel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { inicio } from '@/routes';
import { index } from '@/routes/novedades';
import type { CambioNovedad, VersionNovedades } from '@/types';

/**
 * Cambio de la versión actual con su explicación paso a paso y el acceso a la pantalla.
 */
function TarjetaCambio({ cambio }: { cambio: CambioNovedad }) {
    return (
        <article className="flex flex-col gap-3 rounded-xl border border-zinc-200/80 p-4 dark:border-white/[0.07]">
            <div className="space-y-1.5">
                {cambio.modulo && <Badge variant="secondary">{cambio.modulo}</Badge>}
                <h3 className="text-sm font-semibold text-zinc-900 dark:text-white">{cambio.titulo}</h3>
                <p className="text-[13px] text-pretty text-zinc-600 dark:text-zinc-400">{cambio.descripcion}</p>
            </div>

            {cambio.pasos.length > 0 && (
                <div className="space-y-2">
                    <p className="text-[11px] font-semibold tracking-[0.06em] text-zinc-500 uppercase dark:text-zinc-400">
                        Cómo usarlo
                    </p>
                    <ol className="space-y-2">
                        {cambio.pasos.map((paso, posicion) => (
                            <li key={paso} className="flex gap-2.5 text-[13px] text-zinc-700 dark:text-zinc-300">
                                <span className="bg-index-50 text-index-600 dark:bg-index-500/10 dark:text-index-300 flex size-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums">
                                    {posicion + 1}
                                </span>
                                <span className="text-pretty">{paso}</span>
                            </li>
                        ))}
                    </ol>
                </div>
            )}

            {cambio.enlace && (
                <div className="mt-auto pt-1">
                    <Button variant="outline" size="sm" asChild>
                        <Enlace href={cambio.enlace}>
                            Ir a la pantalla
                            <ArrowRight />
                        </Enlace>
                    </Button>
                </div>
            )}
        </article>
    );
}

/**
 * Versión del sistema: la actual muestra cada cambio con sus pasos; las anteriores,
 * un resumen de lo que trajeron.
 */
function Version({ version }: { version: VersionNovedades }) {
    return (
        <Panel
            titulo={
                <span className="flex items-center gap-2">
                    Versión {version.version}
                    {version.actual && <Badge variant="exito">Actual</Badge>}
                </span>
            }
            descripcion={`${version.fecha} · ${version.titulo}`}
        >
            {version.resumen && (
                <p className="mb-5 max-w-3xl text-sm text-pretty text-zinc-600 dark:text-zinc-300">{version.resumen}</p>
            )}

            {version.actual ? (
                <div className="grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
                    {version.cambios.map((cambio) => (
                        <TarjetaCambio key={cambio.titulo} cambio={cambio} />
                    ))}
                </div>
            ) : (
                <ul className="divide-y divide-zinc-100 overflow-hidden rounded-xl border border-zinc-200/80 dark:divide-white/[0.05] dark:border-white/[0.07]">
                    {version.cambios.map((cambio) => (
                        <li key={cambio.titulo} className="space-y-0.5 px-4 py-3">
                            <p className="text-sm font-medium text-zinc-900 dark:text-white">{cambio.titulo}</p>
                            <p className="text-[13px] text-pretty text-zinc-500 dark:text-zinc-400">
                                {cambio.descripcion}
                            </p>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

export default function Novedades({ versiones }: { versiones: VersionNovedades[] }) {
    return (
        <div className="space-y-6">
            {versiones.map((version) => (
                <Version key={version.version} version={version} />
            ))}
        </div>
    );
}

Novedades.layout = {
    titulo: 'Novedades del sistema',
    subtitulo: 'Lo que cambió en cada versión del sistema y cómo usarlo.',
    icono: 'novedades',
    migas: [
        { titulo: 'Inicio', href: inicio.url() },
        { titulo: 'Novedades', href: index.url() },
    ],
};
