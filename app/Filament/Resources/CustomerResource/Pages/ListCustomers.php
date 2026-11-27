<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Resources\CustomerResource;
use App\Models\Customer;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos')
                ->badge(Customer::count()),
            'active' => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge(Customer::where('status', 'active')->count())
                ->badgeColor('success'),
            'inactive' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive'))
                ->badge(Customer::where('status', 'inactive')->count())
                ->badgeColor('danger'),
            'with_subscription' => Tab::make('Com assinatura')
                ->icon('heroicon-m-credit-card')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('subscriptions'))
                ->badge(Customer::whereHas('subscriptions')->count())
                ->badgeColor('primary'),
        ];
    }
}
