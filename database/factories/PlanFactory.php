<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        $name = $this->faker->randomElement(['Starter', 'Pro', 'Business', 'Enterprise', 'Basic', 'Premium']);

        return [
            'name'        => $name,
            'slug'        => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1, 99),
            'price'       => $this->faker->randomElement([29.90, 49.90, 99.90, 199.90, 499.90]),
            'interval'    => $this->faker->randomElement(['monthly', 'monthly', 'annual']),
            'features'    => [
                $this->faker->randomElement(['Acesso ilimitado', 'Relatórios avançados', 'Suporte prioritário']),
                $this->faker->randomElement(['API access', 'Integrações premium', 'Múltiplos usuários']),
                $this->faker->randomElement(['Backup automático', 'SLA 99.9%', 'Custom domain']),
            ],
            'is_active'   => $this->faker->boolean(80),
            'trial_days'  => $this->faker->randomElement([0, 0, 7, 14, 30]),
            'description' => $this->faker->sentence(),
        ];
    }
}
