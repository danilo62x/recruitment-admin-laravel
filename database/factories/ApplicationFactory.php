<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    public function definition(): array
    {
        return [
            'vacancy_id'      => Vacancy::factory(),
            'candidate_id'    => Candidate::factory(),
            'stage'           => $this->faker->randomElement(['triagem', 'triagem', 'entrevista', 'entrevista', 'proposta', 'contratado', 'reprovado']),
            'salary_proposed' => $this->faker->optional(0.6)->numberBetween(3000, 15000),
            'applied_at'      => $this->faker->dateTimeBetween('-6 months', 'now'),
            'notes'           => $this->faker->optional()->sentence(),
        ];
    }
}
