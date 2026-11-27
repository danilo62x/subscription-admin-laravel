<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        $startedAt = $this->faker->dateTimeBetween('-18 months', '-1 month');
        $status    = $this->faker->randomElement(['active', 'active', 'active', 'trial', 'cancelled', 'overdue']);

        return [
            'customer_id'   => Customer::factory(),
            'plan_id'       => Plan::factory(),
            'status'        => $status,
            'started_at'    => $startedAt->format('Y-m-d'),
            'renews_at'     => (clone $startedAt)->modify('+1 month')->format('Y-m-d'),
            'trial_ends_at' => $status === 'trial' ? (clone $startedAt)->modify('+14 days')->format('Y-m-d') : null,
            'cancelled_at'  => $status === 'cancelled' ? $this->faker->dateTimeBetween($startedAt, 'now')->format('Y-m-d') : null,
            'notes'         => $this->faker->optional()->sentence(),
        ];
    }
}
