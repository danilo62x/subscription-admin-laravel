<?php

namespace App\Filament\Resources\SubscriptionResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';
    protected static ?string $title = 'Faturas';
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $icon = 'heroicon-o-document-text';

    protected const STATUSES = [
        'paid'    => 'Paga',
        'pending' => 'Pendente',
        'overdue' => 'Vencida',
    ];

    protected const STATUS_COLORS = [
        'paid'    => 'success',
        'pending' => 'warning',
        'overdue' => 'danger',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')
                ->label('Número')
                ->default(fn (): string => 'INV-' . strtoupper(Str::random(8)))
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('amount')
                ->label('Valor')
                ->numeric()
                ->prefix('R$')
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(self::STATUSES)
                ->default('pending')
                ->native(false)
                ->required(),
            Forms\Components\DatePicker::make('due_at')
                ->label('Vencimento')
                ->displayFormat('d/m/Y')
                ->required(),
            Forms\Components\DatePicker::make('paid_at')
                ->label('Pago em')
                ->displayFormat('d/m/Y'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Número')
                    ->copyable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Vencimento')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Pago em')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('markPaid')
                    ->label('Marcar paga')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status !== 'paid')
                    ->action(function ($record): void {
                        $record->update(['status' => 'paid', 'paid_at' => now()->toDateString()]);
                        Notification::make()->title('Fatura marcada como paga')->success()->send();
                    }),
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
