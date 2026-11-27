<?php

namespace App\Filament\Resources\PlanResource\Pages;

use App\Filament\Resources\PlanResource;
use App\Models\Plan;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPlans extends ListRecords
{
    protected static string $resource = PlanResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos')
                ->badge(Plan::count()),
            'active' => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(Plan::where('is_active', true)->count())
                ->badgeColor('success'),
            'inactive' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Plan::where('is_active', false)->count())
                ->badgeColor('gray'),
            'monthly' => Tab::make('Mensal')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('interval', 'monthly'))
                ->badge(Plan::where('interval', 'monthly')->count())
                ->badgeColor('info'),
            'annual' => Tab::make('Anual')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('interval', 'annual'))
                ->badge(Plan::where('interval', 'annual')->count())
                ->badgeColor('warning'),
        ];
    }
}
