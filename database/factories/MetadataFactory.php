<?php

namespace Database\Factories;

use App\Models\Metadata;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Metadata>
 */
class MetadataFactory extends Factory {
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'composite_id' => "{$this->faker->word}/{$this->faker->word}",
            'title' => $this->faker->sentence(3),
            'description' => 'Fake Artist - something',
            'album' => $this->faker->word,
            'duration' => $this->faker->numberBetween(60, 500),
            'uuid' => Str::uuid()->toString(),
        ];
    }
}
