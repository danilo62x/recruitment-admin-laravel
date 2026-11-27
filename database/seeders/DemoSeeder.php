<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Client;
use App\Models\Vacancy;
use App\Models\VacancySkill;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    protected const SKILLS_POOL = [
        'PHP', 'Laravel', 'Python', 'Node.js', 'TypeScript', 'JavaScript',
        'React', 'Vue.js', 'SQL', 'PostgreSQL', 'MongoDB', 'Docker',
        'Kubernetes', 'AWS', 'Git', 'REST APIs', 'Java', 'Spring Boot', 'Go',
    ];

    protected const LEVELS = ['basico', 'intermediario', 'intermediario', 'avancado'];

    public function run(): void
    {
        // Empresas clientes
        $clients = Client::factory()->count(10)->create();

        // Vagas por empresa
        $vacancies = collect();
        foreach ($clients as $client) {
            $count = rand(2, 5);
            $newVacancies = Vacancy::factory()
                ->count($count)
                ->create(['client_id' => $client->id]);
            $vacancies = $vacancies->merge($newVacancies);
        }

        // Skills para cada vaga
        foreach ($vacancies as $vacancy) {
            $skills = collect(self::SKILLS_POOL)->shuffle()->take(rand(2, 5));
            foreach ($skills->values() as $sort => $skill) {
                VacancySkill::create([
                    'vacancy_id' => $vacancy->id,
                    'skill_name' => $skill,
                    'level'      => self::LEVELS[array_rand(self::LEVELS)],
                    'sort'       => $sort,
                ]);
            }
        }

        // Candidatos
        $candidates = Candidate::factory()->count(50)->create();

        // Candidaturas (cada candidato se candidata a 1-4 vagas)
        $stages = ['triagem', 'triagem', 'entrevista', 'entrevista', 'proposta', 'contratado', 'reprovado'];
        $usedPairs = [];

        foreach ($candidates as $candidate) {
            $selectedVacancies = $vacancies->random(rand(1, 4));

            foreach ($selectedVacancies as $vacancy) {
                $key = $candidate->id . '_' . $vacancy->id;
                if (isset($usedPairs[$key])) {
                    continue;
                }
                $usedPairs[$key] = true;

                Application::create([
                    'vacancy_id'      => $vacancy->id,
                    'candidate_id'    => $candidate->id,
                    'stage'           => $stages[array_rand($stages)],
                    'salary_proposed' => rand(0, 10) > 3 ? rand(3000, 15000) : null,
                    'applied_at'      => now()->subDays(rand(0, 180)),
                    'notes'           => rand(0, 3) === 0 ? fake()->sentence() : null,
                ]);
            }
        }
    }
}
