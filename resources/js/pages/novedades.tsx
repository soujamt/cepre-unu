import { ArrowRight } from '@keyline-icons/react/fill';
import { Enlace } from '@/components/enlace';
import { DetalleCambio } from '@/components/novedad';
import { Panel } from '@/components/panel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { inicio } from '@/routes';
import { index } from '@/routes/novedades';
import type { CambioNovedad, VersionNovedades } from '@/types';

/**
 * Cambio de la versión actual con su captura, su explicación paso a paso y el acceso a
 * la pantalla. Los números de la captura son los de los pasos.
 */
function TarjetaCambio({ cambio }: { cambio: CambioNovedad }) {
    return (
        <article className="rounded-xl border border-zinc-200/80 p-4 sm:p-5 dark:border-white/[0.07]">
            <DetalleCambio
                cambio={cambio}
                claseCaptura="max-h-[28rem] w-auto"
                encabezado={
                    <div className="space-y-1.5">
                        {cambio.modulo && <Badge variant="secondary">{cambio.modulo}</Badge>}
                        <h3 className="text-sm font-semibold text-zinc-900 dark:text-white">{cambio.titulo}</h3>
                        <p className="text-[13px] text-pretty text-zinc-600 dark:text-zinc-400">{cambio.descripcion}</p>
                    </div>
                }
                pie={
                    cambio.enlace && (
                        <div className="mt-auto pt-1">
                            <Button variant="outline" size="sm" asChild>
                                <Enlace href={cambio.enlace}>
                                    Ir a la pantalla
                                    <ArrowRight />
                                </Enlace>
                            </Button>
                        </div>
                    )
                }
            />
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
                <div className="space-y-3">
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
