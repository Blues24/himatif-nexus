<?php

namespace Database\Factories;

use App\Models\Kegiatan;
use App\Models\KegiatanTautan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KegiatanTautan>
 */
class KegiatanTautanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kegiatan_id' => Kegiatan::factory(),
            'jenis' => $this->faker->randomElement(['gform', 'gdrive']),
            'label' => $this->faker->sentence(),
            'url' => $this->faker->url(),
            'urutan' => $this->faker->numberBetween(0, 1000),
        ];
    }

    public function gform(): static
    {
        return $this->state(fn () => ['jenis' => 'gform']);
    }

    public function gdrive(): static
    {
        return $this->state(fn () => ['jenis' => 'gdrive']);
    }
}
