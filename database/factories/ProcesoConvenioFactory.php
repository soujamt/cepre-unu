<?php

namespace Database\Factories;

use App\Enums\EstadoCatalogo;
use App\Models\ProcesoConvenio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * El proceso y la sede (de tipo convenio) se pasan al crearlo: id_proceso e id_sede.
 *
 * @extends Factory<ProcesoConvenio>
 */
class ProcesoConvenioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'numero_convenio_pcv' => fake()->unique()->numberBetween(1, 999).'-2026-UNU',
            'cupo_maximo_pcv' => 100,
            'fecha_inicio_pcv' => null,
            'fecha_fin_pcv' => null,
            'estado_pcv' => EstadoCatalogo::Habilitado->value,
        ];
    }

    /**
     * Con un cupo pequeño, para probar el convenio lleno.
     */
    public function conCupo(int $cupo): static
    {
        return $this->state(fn (array $attributes): array => ['cupo_maximo_pcv' => $cupo]);
    }

    public function deshabilitado(): static
    {
        return $this->state(fn (array $attributes): array => ['estado_pcv' => EstadoCatalogo::Deshabilitado->value]);
    }
}
