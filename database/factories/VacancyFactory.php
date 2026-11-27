<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vacancy>
 */
class VacancyFactory extends Factory
{
    protected $model = Vacancy::class;

    protected const TITLES = [
        'Desenvolvedor Backend', 'Desenvolvedor Frontend', 'Desenvolvedor Full Stack',
        'Analista de Dados', 'Engenheiro de Software', 'Product Manager',
        'UX Designer', 'DevOps Engineer', 'Analista de QA', 'Scrum Master',
        'Arquiteto de Software', 'Analista de Sistemas', 'Tech Lead',
        'Gerente de Projetos', 'Analista de Business Intelligence',
    ];

    protected const LOCATIONS = [
        'São Paulo, SP', 'Rio de Janeiro, RJ', 'Belo Horizonte, MG',
        'Curitiba, PR', 'Porto Alegre, RS', 'Brasília, DF',
        'Florianópolis, SC', 'Recife, PE', 'Salvador, BA', 'Remoto',
    ];

    public function definition(): array
    {
        $status = $this->faker->randomElement(['aberta', 'aberta', 'aberta', 'pausada', 'fechada']);
        $salaryMin = $this->faker->numberBetween(3000, 8000);

        return [
            'client_id'   => Client::factory(),
            'title'       => $this->faker->randomElement(self::TITLES),
            'seniority'   => $this->faker->randomElement(['jr', 'pl', 'pl', 'sr', 'esp']),
            'status'      => $status,
            'salary_min'  => $salaryMin,
            'salary_max'  => $salaryMin + $this->faker->numberBetween(1000, 5000),
            'openings'    => $this->faker->numberBetween(1, 5),
            'description' => $this->faker->paragraphs(3, true),
            'location'    => $this->faker->randomElement(self::LOCATIONS),
            'remote'      => $this->faker->boolean(40),
            'closed_at'   => $status === 'fechada' ? $this->faker->dateTimeBetween('-3 months', 'now') : null,
        ];
    }
}
