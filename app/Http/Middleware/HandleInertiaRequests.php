<?php

namespace App\Http\Middleware;

use App\Models\Usuario;
use App\Support\NovedadesSistema;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Vista raíz que se carga en la primera visita a una página Inertia.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(private NovedadesSistema $novedades) {}

    /**
     * Datos compartidos con todas las páginas: la aplicación (con la versión de las
     * novedades), el usuario, sus permisos y las novedades que aún no vio.
     *
     * Los avisos (toasts) no van aquí: se envían con Inertia::flash() para que no
     * queden guardados en el historial del navegador.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'app' => [
                'nombre' => config('app.name'),
                'version' => $this->novedades->versionActual(),
            ],
            'auth' => fn (): array => $this->datosDeSesion($request->user()),
            'novedades' => fn (): ?array => $request->user() instanceof Usuario ? $this->novedades->avisoPendiente($request->user()) : null,
        ];
    }

    /**
     * @return array{user: array{nombre: string, correo: string, iniciales: string}|null, permisos: array{administrador: bool, claves: list<string>}}
     */
    private function datosDeSesion(?Usuario $usuario): array
    {
        if ($usuario === null) {
            return [
                'user' => null,
                'permisos' => ['administrador' => false, 'claves' => []],
            ];
        }

        return [
            'user' => [
                'nombre' => $usuario->nombreVisible(),
                'correo' => $usuario->correoOculto(),
                'iniciales' => $usuario->iniciales(),
            ],
            'permisos' => $usuario->resumenPermisos(),
        ];
    }
}
