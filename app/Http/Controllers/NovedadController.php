<?php

namespace App\Http\Controllers;

use App\Support\NovedadesSistema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Novedades del sistema: lo que cambió en cada versión y cómo usarlo. Abrir la
 * pantalla cuenta como haber visto las novedades de la versión actual.
 */
class NovedadController extends Controller
{
    public function index(Request $request, NovedadesSistema $novedades): Response
    {
        $novedades->marcarVistas($request->user());

        return Inertia::render('novedades', [
            'versiones' => $novedades->paraUsuario($request->user()),
        ]);
    }

    /**
     * Cierra el aviso de novedades: no vuelve a salir hasta la próxima versión.
     */
    public function marcarVistas(Request $request, NovedadesSistema $novedades): RedirectResponse
    {
        $novedades->marcarVistas($request->user());

        return back();
    }
}
