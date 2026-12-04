<?php

namespace App\Http\Controllers\ConfiguracionAcademica;

use App\Enums\EstadoCatalogo;
use App\Enums\TipoSede;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\Concerns\EligeProceso;
use App\Http\Requests\ConfiguracionAcademica\ConvenioRequest;
use App\Models\ProcesoConvenio;
use App\Models\Sede;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Convenios con municipalidades en cada proceso: número del convenio firmado, cupo de
 * alumnos (se amplía con una adenda) y fechas de inscripción si son distintas de las del
 * proceso. La municipalidad se registra antes en Sedes con el tipo Convenio.
 */
class ConvenioController extends CatalogoController
{
    use EligeProceso;

    public function index(Request $request): Response
    {
        $proceso = $this->procesoElegido($request);
        $filtros = $this->filtros($request);

        $convenios = ProcesoConvenio::query()
            ->with('sede')
            ->where('id_proceso', $proceso?->id_pro)
            ->when($filtros['buscar'] !== '', fn (Builder $query) => $query->where(fn (Builder $interna) => $interna
                ->where('numero_convenio_pcv', 'like', "%{$filtros['buscar']}%")
                ->orWhereHas('sede', fn (Builder $sede) => $sede->where('nombre_sed', 'like', "%{$filtros['buscar']}%"))))
            ->when($filtros['estado'] !== [], fn (Builder $query) => $query->whereIn('estado_pcv', $filtros['estado']))
            ->orderBy('id_pcv')
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (ProcesoConvenio $convenio): array => [
                'id' => $convenio->id_pcv,
                'municipalidad' => $convenio->sede?->nombre_sed,
                'numero' => $convenio->numero_convenio_pcv,
                'cupo' => $convenio->cupo_maximo_pcv,
                'inscritos' => $convenio->inscritos(),
                'inicio' => $convenio->fecha_inicio_pcv?->format('d/m/Y'),
                'fin' => $convenio->fecha_fin_pcv?->format('d/m/Y'),
                'formulario' => [
                    'id_sede' => (string) $convenio->id_sede,
                    'numero_convenio' => $convenio->numero_convenio_pcv,
                    'cupo_maximo' => (string) $convenio->cupo_maximo_pcv,
                    'fecha_inicio' => $convenio->fecha_inicio_pcv?->format('Y-m-d') ?? '',
                    'fecha_fin' => $convenio->fecha_fin_pcv?->format('Y-m-d') ?? '',
                ],
                'estado' => $convenio->estado_pcv->value,
                'registro' => $this->registro($convenio->creado_en),
            ]);

        return Inertia::render('configuracion-academica/convenios', [
            'convenios' => $convenios,
            'filtros' => $filtros,
            'procesos' => $this->opcionesProceso(),
            'proceso' => $this->resumenProceso($proceso),
            'municipalidades' => Sede::query()
                ->where('tipo_sed', TipoSede::Convenio->value)
                ->where('estado_sed', EstadoCatalogo::Habilitado->value)
                ->orderBy('nombre_sed')
                ->get()
                ->map(fn (Sede $sede): array => ['valor' => (string) $sede->id_sed, 'nombre' => $sede->nombre_sed]),
        ]);
    }

    public function store(ConvenioRequest $request): RedirectResponse
    {
        ProcesoConvenio::query()->create([
            ...$this->datos($request),
            'id_proceso' => (int) $request->validated('id_proceso'),
            'estado_pcv' => EstadoCatalogo::Habilitado->value,
        ]);

        return $this->volverCon('Convenio registrado correctamente.');
    }

    public function update(ConvenioRequest $request, ProcesoConvenio $convenio): RedirectResponse
    {
        $convenio->update($this->datos($request));

        return $this->volverCon('Convenio actualizado correctamente.');
    }

    public function estado(ProcesoConvenio $convenio): RedirectResponse
    {
        return $this->alternarEstado($convenio, 'estado_pcv', 'Estado del convenio actualizado.');
    }

    public function destroy(ProcesoConvenio $convenio): RedirectResponse
    {
        return $this->eliminarSiNoSeUsa(
            $convenio,
            $convenio->inscripciones()->exists() ? 'El convenio tiene alumnos inscritos y no puede eliminarse; puede deshabilitarlo.' : null,
            'Convenio eliminado correctamente.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(ConvenioRequest $request): array
    {
        return [
            'id_sede' => (int) $request->validated('id_sede'),
            'numero_convenio_pcv' => $request->validated('numero_convenio'),
            'cupo_maximo_pcv' => (int) $request->validated('cupo_maximo'),
            'fecha_inicio_pcv' => $request->validated('fecha_inicio') ?: null,
            'fecha_fin_pcv' => $request->validated('fecha_fin') ?: null,
        ];
    }
}
