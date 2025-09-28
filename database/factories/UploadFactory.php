<?php

namespace Database\Factories;

use App\Models\Upload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Upload>
 */
class UploadFactory extends Factory
{
    protected $model = Upload::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'filename' => fake()->uuid() . '_' . time() . '.jpg',
            'original_filename' => fake()->word() . '.jpg',
            'mime_type' => 'image/jpeg',
            'size' => fake()->numberBetween(100000, 5000000),
            'checksum' => fake()->sha256(),
            'upload_session_id' => fake()->uuid(),
            'total_chunks' => fake()->numberBetween(1, 10),
            'uploaded_chunks' => 0,
            'status' => 'pending',
        ];
    }

    public function completed(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'uploaded_chunks' => $attributes['total_chunks'],
                'status' => 'completed',
            ];
        });
    }
}
