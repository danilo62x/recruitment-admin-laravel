<?php

namespace Database\Factories;

use App\Models\Candidate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Candidate>
 */
class CandidateFactory extends Factory
{
    protected $model = Candidate::class;

    protected const ROLES = [
        'Desenvolvedor Backend', 'Desenvolvedor Frontend', 'Analista de Dados',
        'Engenheiro de Software', 'UX Designer', 'DevOps Engineer',
        'Analista de QA', 'Gerente de Projetos', 'Product Owner',
        'Scrum Master', 'Tech Lead', 'Analista de Sistemas',
    ];

    public function definition(): array
    {
        $name   = $this->faker->name();
        $colors = ['465fff', '7c3aed', '059669', 'dc2626', 'ea580c', '0891b2'];
        $bg     = $this->faker->randomElement($colors);

        return [
            'name'         => $name,
            'email'        => $this->faker->unique()->safeEmail(),
            'phone'        => $this->faker->phoneNumber(),
            'current_role' => $this->faker->randomElement(self::ROLES),
            'linkedin'     => 'https://linkedin.com/in/' . $this->faker->slug(2),
            'resume'       => null,
            'city'         => $this->faker->city(),
            'country'      => 'Brasil',
            'avatar'       => 'https://ui-avatars.com/api/?background=' . $bg . '&color=fff&name=' . urlencode($name),
            'status'       => $this->faker->randomElement(['ativo', 'ativo', 'ativo', 'inativo', 'contratado']),
            'notes'        => $this->faker->optional()->sentence(),
        ];
    }
}
