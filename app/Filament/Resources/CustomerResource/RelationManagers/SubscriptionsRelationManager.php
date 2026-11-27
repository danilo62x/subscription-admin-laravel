<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Models\Plan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';
    protected static ?string $title = 'Assinaturas';
    protected static ?string $recordTitleAttribute = 'status';
    protected static ?string $icon = 'heroicon-o-credit-card';

    protected const STATUSES = [
        'trial'     => 'Trial',
        'active'    => 'Ativa',
        'cancelled' => 'Cancelada',
        'overdue'   => 'Inadimplente',
    ];

    protected const STATUS_COLORS = [
        'trial'     => 'info',
        'active'    => 'success',
        'cancelled' => 'gray',
        'overdue'   => 'danger',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('plan_id')
                ->label('Plano')
                ->relationship('plan', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(self::STATUSES)
                ->default('trial')
                ->native(false)
                ->required(),
            Forms\Components\DatePicker::make('started_at')
                ->label('Início')
                ->displayFormat('d/m/Y')
                ->default(now()),
            Forms\Components\DatePicker::make('renews_at')
                ->label('Renova em')
                ->displayFormat('d/m/Y'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->columns([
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
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Início')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('renews_at')
                    ->label('Renova em')
                    ->date('d/m/Y'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
