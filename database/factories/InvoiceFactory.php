<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement(['paid', 'paid', 'paid', 'pending', 'overdue']);
        $dueAt  = $this->faker->dateTimeBetween('-12 months', '+1 month');

        return [
            'subscription_id' => Subscription::factory(),
            'number'          => 'INV-' . strtoupper(Str::random(8)),
            'amount'          => $this->faker->randomElement([29.90, 49.90, 99.90, 199.90, 499.90]),
            'status'          => $status,
            'due_at'          => $dueAt->format('Y-m-d'),
            'paid_at'         => $status === 'paid' ? $dueAt->format('Y-m-d') : null,
            'notes'           => $this->faker->optional()->sentence(),
        ];
    }
}
