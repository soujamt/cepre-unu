import { Maximize } from '@keyline-icons/react/fill';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type { CambioNovedad, CapturaNovedad, MarcaNovedad } from '@/types';

/**
 * Número de un paso: relleno cuando la captura lo señala con una marca, para que se
 * vea a qué marca corresponde; claro cuando el paso no tiene marca.
 */
function NumeroPaso({ numero, conMarca, resaltado }: { numero: number; conMarca: boolean; resaltado: boolean }) {
    return (
        <span
            className={cn(
                'flex size-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums transition-shadow',
                conMarca ? 'bg-index-500 text-white' : 'bg-index-50 text-index-600 dark:bg-index-500/10 dark:text-index-300',
                resaltado && 'ring-index-200 dark:ring-index-500/40 ring-4',
            )}
        >
            {numero}
        </span>
    );
}

/**
 * Marca numerada sobre la captura, en la posición del paso (en % de la imagen).
 */
function Marca({ marca, resaltada, grande }: { marca: MarcaNovedad; resaltada: boolean; grande: boolean }) {
    return (
        <span
            aria-hidden
            className="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2"
            style={{ left: `${marca.x}%`, top: `${marca.y}%` }}
        >
            {resaltada && <span className="bg-index-400/60 absolute inset-0 animate-ping rounded-full" />}
            <span
                className={cn(
                    'bg-index-500 relative flex items-center justify-center rounded-full font-semibold text-white shadow-md ring-2 ring-white transition-transform tabular-nums',
                    grande ? 'size-8 text-sm' : 'size-6 text-xs',
                    resaltada && 'scale-125',
                )}
            >
                {marca.paso}
            </span>
        </span>
    );
}

/**
 * Imagen con sus marcas. El contenedor toma el tamaño exacto de la imagen para que
 * las marcas (en %) caigan siempre en su sitio, aunque la imagen se achique.
 */
function ImagenConMarcas({
    captura,
    pasoResaltado,
    grande = false,
    className,
}: {
    captura: CapturaNovedad;
    pasoResaltado: number | null;
    grande?: boolean;
    className?: string;
}) {
    return (
        <span className="relative mx-auto block w-fit max-w-full">
            <img
                src={captura.url}
                alt={captura.descripcion}
                width={captura.ancho}
                height={captura.alto}
                loading="lazy"
                className={cn('block h-auto max-w-full', className)}
            />
            {captura.marcas.map((marca) => (
                <Marca key={`${marca.paso}-${marca.x}-${marca.y}`} marca={marca} resaltada={pasoResaltado === marca.paso} grande={grande} />
            ))}
        </span>
    );
}

/**
 * Captura de la pantalla de un cambio con las marcas de sus pasos. Al pulsarla se abre
 * en grande para leerla con calma.
 */
function CapturaConMarcas({
    captura,
    titulo,
    pasoResaltado = null,
    className,
}: {
    captura: CapturaNovedad;
    titulo: string;
    pasoResaltado?: number | null;
    className?: string;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <button
                    type="button"
                    className="group focus-visible:ring-index-500/40 relative block w-full overflow-hidden rounded-xl border border-zinc-200/80 bg-zinc-50 p-2 text-start outline-none focus-visible:ring-2 dark:border-white/[0.08] dark:bg-white/[0.03]"
                    aria-label={`Ampliar la captura: ${captura.descripcion}`}
                >
                    <ImagenConMarcas captura={captura} pasoResaltado={pasoResaltado} className={cn('rounded-lg', className)} />
                    <span className="absolute end-3 top-3 flex items-center gap-1 rounded-md bg-zinc-900/75 px-2 py-1 text-[11px] font-medium text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">
                        <Maximize className="size-3" />
                        Ampliar
                    </span>
                </button>
            </DialogTrigger>

            <DialogContent className="gap-3 p-4 sm:max-w-[min(72rem,94vw)]">
                <DialogHeader className="pe-8 text-start sm:text-start">
                    <DialogTitle className="text-[15px] font-semibold text-zinc-900 dark:text-white">{titulo}</DialogTitle>
                    <DialogDescription className="text-[13px] text-zinc-500 dark:text-zinc-400">{captura.descripcion}</DialogDescription>
                </DialogHeader>
                <div className="overflow-auto rounded-lg border border-zinc-200/80 bg-zinc-50 p-2 dark:border-white/[0.08] dark:bg-white/[0.03]">
                    <ImagenConMarcas captura={captura} pasoResaltado={null} grande className="max-h-[78vh] w-auto rounded-md" />
                </div>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Pasos de un cambio. Al pasar el mouse (o el foco) por un paso con marca, la marca
 * de la captura se resalta para ver dónde se hace.
 */
function PasosNovedad({
    pasos,
    captura,
    pasoResaltado,
    alResaltar,
}: {
    pasos: string[];
    captura: CapturaNovedad | null;
    pasoResaltado: number | null;
    alResaltar: (paso: number | null) => void;
}) {
    const conMarca = new Set(captura?.marcas.map((marca) => marca.paso) ?? []);

    return (
        <ol className="space-y-1">
            {pasos.map((paso, posicion) => {
                const numero = posicion + 1;
                const tieneMarca = conMarca.has(numero);

                return (
                    <li
                        key={paso}
                        tabIndex={tieneMarca ? 0 : undefined}
                        onMouseEnter={() => tieneMarca && alResaltar(numero)}
                        onMouseLeave={() => alResaltar(null)}
                        onFocus={() => tieneMarca && alResaltar(numero)}
                        onBlur={() => alResaltar(null)}
                        className={cn(
                            'flex gap-2.5 rounded-lg px-1.5 py-1 text-[13px] text-zinc-700 outline-none dark:text-zinc-300',
                            tieneMarca && 'hover:bg-index-50/60 focus-visible:bg-index-50/60 dark:hover:bg-index-500/[0.06] dark:focus-visible:bg-index-500/[0.06] cursor-default',
                        )}
                    >
                        <NumeroPaso numero={numero} conMarca={tieneMarca} resaltado={pasoResaltado === numero} />
                        <span className="text-pretty">{paso}</span>
                    </li>
                );
            })}
        </ol>
    );
}

/**
 * Captura muy ancha (una barra de filtros, una tabla completa): al lado de los pasos
 * no se leería, así que va a todo el ancho.
 */
const esAncha = (captura: CapturaNovedad): boolean => captura.ancho / captura.alto >= 2.2;

/**
 * Detalle de un cambio: su encabezado, la captura con las marcas y los pasos. En
 * pantallas grandes la captura va al lado de los pasos (salvo las muy anchas, que van
 * a todo el ancho); en las chicas, entre el texto y los pasos.
 */
export function DetalleCambio({
    cambio,
    encabezado,
    pie,
    claseCaptura,
}: {
    cambio: CambioNovedad;
    encabezado: ReactNode;
    pie?: ReactNode;
    claseCaptura?: string;
}) {
    const [pasoResaltado, setPasoResaltado] = useState<number | null>(null);
    const { captura } = cambio;
    const alLado = captura !== null && !esAncha(captura);

    return (
        <div className={cn('grid gap-3', alLado && 'lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:grid-rows-[auto_1fr] lg:gap-x-6')}>
            <div className="min-w-0">{encabezado}</div>

            {captura && (
                <div className={cn('min-w-0', alLado && 'lg:col-start-2 lg:row-span-2 lg:row-start-1')}>
                    <CapturaConMarcas captura={captura} titulo={cambio.titulo} pasoResaltado={pasoResaltado} className={claseCaptura} />
                </div>
            )}

            <div className="flex min-w-0 flex-col gap-3">
                {cambio.pasos.length > 0 && (
                    <div className="space-y-1.5">
                        <p className="text-[11px] font-semibold tracking-[0.06em] text-zinc-500 uppercase dark:text-zinc-400">Cómo usarlo</p>
                        <PasosNovedad pasos={cambio.pasos} captura={captura} pasoResaltado={pasoResaltado} alResaltar={setPasoResaltado} />
                    </div>
                )}
                {pie}
            </div>
        </div>
    );
}
