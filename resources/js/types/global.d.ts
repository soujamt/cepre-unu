import type { Auth, Aviso, DatosLayout, VersionNovedades } from '@/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            app: { nombre: string; version: string };
            auth: Auth;
            /** Novedades de la versión actual que el usuario aún no vio. */
            novedades: VersionNovedades | null;
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: Aviso;
            /** Segundos que faltan para volver a intentar el inicio de sesión. */
            segundosBloqueo?: number;
        };
        layoutProps: DatosLayout;
    }
}
