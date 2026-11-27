<?php

namespace Database\Factories;

use App\Models\Vacancy;
use App\Models\VacancySkill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\VacancySkill>
 */
class VacancySkillFactory extends Factory
{
    protected $model = VacancySkill::class;

    protected const SKILLS = [
        'PHP', 'Laravel', 'Python', 'Django', 'Node.js', 'TypeScript', 'JavaScript',
        'React', 'Vue.js', 'Angular', 'SQL', 'MySQL', 'PostgreSQL', 'MongoDB',
        'Docker', 'Kubernetes', 'AWS', 'Git', 'CI/CD', 'REST APIs',
        'Java', 'Spring Boot', 'Go', 'Rust', 'C#', '.NET', 'Azure', 'GCP',
    ];

    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory(),
            'skill_name' => $this->faker->randomElement(self::SKILLS),
            'level'      => $this->faker->randomElement(['basico', 'intermediario', 'intermediario', 'avancado']),
            'sort'       => 0,
        ];
    }
}
