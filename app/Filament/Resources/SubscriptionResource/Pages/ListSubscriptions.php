<?php

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Resources\SubscriptionResource;
use App\Models\Subscription;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSubscriptions extends ListRecords
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Subscription::where('status', $status)->count()
            : Subscription::count();

        return [
            'all'       => Tab::make('Todas')->badge($countFor(null)),
            'trial'     => Tab::make('Trial')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'trial'))
                ->badge($countFor('trial'))->badgeColor('info'),
            'active'    => Tab::make('Ativas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge($countFor('active'))->badgeColor('success'),
            'overdue'   => Tab::make('Inadimplentes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'overdue'))
                ->badge($countFor('overdue'))->badgeColor('danger'),
            'cancelled' => Tab::make('Canceladas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($countFor('cancelled'))->badgeColor('gray'),
        ];
    }
}
