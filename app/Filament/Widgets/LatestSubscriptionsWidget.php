<?php

namespace App\Filament\Widgets;

use App\Models\Subscription;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestSubscriptionsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Assinaturas recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Subscription::query()->with(['customer', 'plan'])->latest()->limit(6)
            )
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (Subscription $record): string => $record->customer?->email ?? '—'),
                Tables\Columns\TextColumn::make('plan.name')
                    ->label('Plano')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('plan.price')
                    ->label('Valor')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'trial'     => 'info',
                        'active'    => 'success',
                        'cancelled' => 'gray',
                        'overdue'   => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'trial'     => 'Trial',
                        'active'    => 'Ativa',
                        'cancelled' => 'Cancelada',
                        'overdue'   => 'Inadimplente',
                        default     => $state,
                    }),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Início')
                    ->date('d/m/Y'),
            ])
            ->paginated(false);
    }
}
