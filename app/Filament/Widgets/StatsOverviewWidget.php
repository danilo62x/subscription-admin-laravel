<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Customer;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // MRR: soma das assinaturas ativas mensais + anual/12
        $monthly = (float) Subscription::query()
            ->where('status', 'active')
            ->whereHas('plan', fn ($q) => $q->where('interval', 'monthly'))
            ->with('plan')
            ->get()
            ->sum(fn ($s): float => (float) $s->plan->price);

        $annual = (float) Subscription::query()
            ->where('status', 'active')
            ->whereHas('plan', fn ($q) => $q->where('interval', 'annual'))
            ->with('plan')
            ->get()
            ->sum(fn ($s): float => (float) $s->plan->price / 12);

        $mrr = $monthly + $annual;

        $activeCount    = Subscription::where('status', 'active')->count();
        $cancelledCount = Subscription::where('status', 'cancelled')->count();
        $totalCount     = Subscription::whereIn('status', ['active', 'cancelled'])->count();
        $churnRate      = $totalCount > 0 ? round(($cancelledCount / $totalCount) * 100, 1) : 0;

        $revenue = (float) Invoice::where('status', 'paid')->sum('amount');

        return [
            Stat::make('MRR', 'R$ ' . number_format($mrr, 2, ',', '.'))
                ->description('Receita mensal recorrente')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Assinaturas ativas', (string) $activeCount)
                ->description('Status: ativa')
                ->descriptionIcon('heroicon-m-credit-card')
                ->color('primary'),
            Stat::make('Churn', $churnRate . '%')
                ->description('Taxa de cancelamento')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color($churnRate > 10 ? 'danger' : 'warning'),
            Stat::make('Receita total', 'R$ ' . number_format($revenue, 2, ',', '.'))
                ->description('Faturas pagas')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('info'),
        ];
    }
}
