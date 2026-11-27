<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Planos fixos e realistas
        $plans = collect([
            Plan::create([
                'name'        => 'Starter',
                'slug'        => 'starter',
                'price'       => 29.90,
                'interval'    => 'monthly',
                'features'    => ['Até 1 usuário', '5 GB de armazenamento', 'Suporte por e-mail'],
                'is_active'   => true,
                'trial_days'  => 14,
                'description' => 'Ideal para freelancers e uso pessoal.',
            ]),
            Plan::create([
                'name'        => 'Pro',
                'slug'        => 'pro',
                'price'       => 99.90,
                'interval'    => 'monthly',
                'features'    => ['Até 10 usuários', '50 GB de armazenamento', 'Suporte prioritário', 'Relatórios avançados'],
                'is_active'   => true,
                'trial_days'  => 14,
                'description' => 'Para times pequenos em crescimento.',
            ]),
            Plan::create([
                'name'        => 'Business',
                'slug'        => 'business',
                'price'       => 299.90,
                'interval'    => 'monthly',
                'features'    => ['Usuários ilimitados', '500 GB de armazenamento', 'Suporte 24/7', 'API access', 'SLA 99.9%'],
                'is_active'   => true,
                'trial_days'  => 7,
                'description' => 'Solução completa para empresas.',
            ]),
            Plan::create([
                'name'        => 'Pro Anual',
                'slug'        => 'pro-anual',
                'price'       => 959.00,
                'interval'    => 'annual',
                'features'    => ['Até 10 usuários', '50 GB de armazenamento', 'Suporte prioritário', 'Relatórios avançados', '2 meses grátis'],
                'is_active'   => true,
                'trial_days'  => 0,
                'description' => 'Plano Pro cobrado anualmente com desconto.',
            ]),
            Plan::create([
                'name'        => 'Enterprise',
                'slug'        => 'enterprise',
                'price'       => 999.90,
                'interval'    => 'annual',
                'features'    => ['Usuários ilimitados', 'Armazenamento ilimitado', 'Gerente de conta dedicado', 'Custom domain', 'SLA 99.99%'],
                'is_active'   => false,
                'trial_days'  => 0,
                'description' => 'Para grandes empresas com necessidades customizadas.',
            ]),
        ]);

        // Clientes
        $customers = Customer::factory()->count(24)->create();

        // Assinaturas e faturas
        $statuses  = ['active', 'active', 'active', 'trial', 'cancelled', 'overdue'];

        $customers->each(function (Customer $customer) use ($plans, $statuses) {
            $plan      = $plans->random();
            $status    = fake()->randomElement($statuses);
            $startedAt = fake()->dateTimeBetween('-18 months', '-1 month');

            /** @var Subscription $subscription */
            $subscription = Subscription::create([
                'customer_id'   => $customer->id,
                'plan_id'       => $plan->id,
                'status'        => $status,
                'started_at'    => $startedAt->format('Y-m-d'),
                'renews_at'     => (clone $startedAt)->modify('+' . ($plan->interval === 'annual' ? '1 year' : '1 month'))->format('Y-m-d'),
                'trial_ends_at' => $status === 'trial' ? (clone $startedAt)->modify('+14 days')->format('Y-m-d') : null,
                'cancelled_at'  => $status === 'cancelled' ? fake()->dateTimeBetween($startedAt, 'now')->format('Y-m-d') : null,
            ]);

            // Gera de 1 a 6 faturas por assinatura
            $invoiceCount = fake()->numberBetween(1, 6);
            for ($i = 0; $i < $invoiceCount; $i++) {
                $invStatus = fake()->randomElement(['paid', 'paid', 'paid', 'pending', 'overdue']);
                $dueAt     = fake()->dateTimeBetween('-12 months', '+2 months');

                Invoice::create([
                    'subscription_id' => $subscription->id,
                    'number'          => 'INV-' . strtoupper(Str::random(8)),
                    'amount'          => $plan->price,
                    'status'          => $invStatus,
                    'due_at'          => $dueAt->format('Y-m-d'),
                    'paid_at'         => $invStatus === 'paid' ? $dueAt->format('Y-m-d') : null,
                ]);
            }
        });
    }
}
