<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    protected const INDUSTRIES = [
        'Tecnologia', 'Finanças', 'Saúde', 'Educação', 'Varejo',
        'Logística', 'Indústria', 'Consultoria', 'Telecomunicações', 'Energia',
    ];

    public function definition(): array
    {
        $name = $this->faker->company();

        return [
            'name'     => $name,
            'email'    => $this->faker->unique()->companyEmail(),
            'phone'    => $this->faker->phoneNumber(),
            'website'  => 'https://www.' . $this->faker->domainName(),
            'logo'     => 'https://ui-avatars.com/api/?background=465fff&color=fff&size=128&bold=true&name=' . urlencode($name),
            'city'     => $this->faker->city(),
            'country'  => 'Brasil',
            'industry' => $this->faker->randomElement(self::INDUSTRIES),
            'status'   => $this->faker->randomElement(['active', 'active', 'active', 'inactive']),
            'notes'    => $this->faker->optional()->sentence(),
        ];
    }
}
