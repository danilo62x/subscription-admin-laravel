<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriptionResource\Pages;
use App\Filament\Resources\SubscriptionResource\RelationManagers;
use App\Models\Subscription;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;
    protected static ?string $recordTitleAttribute = 'id';
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Receita';
    protected static ?string $navigationLabel = 'Assinaturas';
    protected static ?string $modelLabel = 'Assinatura';
    protected static ?string $pluralModelLabel = 'Assinaturas';
    protected static ?int $navigationSort = 2;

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

    public static function getGloballySearchableAttributes(): array
    {
        return ['customer.name', 'customer.email', 'plan.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cliente' => $record->customer?->name ?? '—',
            'Plano'   => $record->plan?->name ?? '—',
            'Status'  => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'active')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da assinatura')
                    ->icon('heroicon-o-credit-card')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                Forms\Components\TextInput::make('email')->label('Email')->email()->required()->unique('customers', 'email'),
                            ]),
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
                            ->label('Data de início')
                            ->displayFormat('d/m/Y')
                            ->default(now()),
                        Forms\Components\DatePicker::make('renews_at')
                            ->label('Renova em')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('trial_ends_at')
                            ->label('Trial encerra em')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('cancelled_at')
                            ->label('Cancelada em')
                            ->displayFormat('d/m/Y'),
                    ]),
                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('customer.avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Subscription $record): string => 'https://ui-avatars.com/api/?background=6d28d9&color=fff&name=' . urlencode($record->customer?->name ?? 'S')),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->description(fn (Subscription $record): string => $record->customer?->email ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('plan.name')
                    ->label('Plano')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('plan.price')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('plan.interval')
                    ->label('Intervalo')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => $state === 'monthly' ? 'Mensal' : ($state === 'annual' ? 'Anual' : '—'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Início')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('renews_at')
                    ->label('Renova em')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (Subscription $record): string => $record->renews_at && $record->renews_at->isPast() ? 'danger' : 'gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('plan')
                    ->label('Plano')
                    ->relationship('plan', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('started_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Iniciada de'),
                        Forms\Components\DatePicker::make('until')->label('Iniciada até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('started_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('started_at', '<=', $v));
                    }),
                Tables\Filters\Filter::make('renews_past')
                    ->label('Renovação vencida')
                    ->query(fn (Builder $query): Builder => $query->whereDate('renews_at', '<', now()))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('cancel')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Subscription $record): bool => in_array($record->status, ['trial', 'active', 'overdue']))
                    ->action(function (Subscription $record): void {
                        $record->update([
                            'status'       => 'cancelled',
                            'cancelled_at' => now()->toDateString(),
                        ]);
                        Notification::make()->title('Assinatura cancelada')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markActive')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('markOverdue')
                        ->label('Marcar inadimplente')
                        ->icon('heroicon-o-exclamation-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'overdue']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Assinatura')
                        ->schema([
                            Infolists\Components\TextEntry::make('customer.name')
                                ->label('Cliente')
                                ->weight('bold')
                                ->icon('heroicon-o-user'),
                            Infolists\Components\TextEntry::make('customer.email')
                                ->label('Email')
                                ->icon('heroicon-o-envelope')
                                ->copyable()
                                ->placeholder('—'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('started_at')->label('Início')->date('d/m/Y'),
                            Infolists\Components\TextEntry::make('renews_at')->label('Renova em')->date('d/m/Y')->placeholder('—'),
                            Infolists\Components\TextEntry::make('cancelled_at')->label('Cancelada em')->date('d/m/Y')->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Plano')
                        ->schema([
                            Infolists\Components\TextEntry::make('plan.name')->label('Nome')->weight('bold'),
                            Infolists\Components\TextEntry::make('plan.price')->label('Preço')->money('BRL')->color('success'),
                            Infolists\Components\TextEntry::make('plan.interval')
                                ->label('Intervalo')
                                ->badge()
                                ->formatStateUsing(fn (?string $state): string => $state === 'monthly' ? 'Mensal' : 'Anual'),
                            Infolists\Components\TextEntry::make('trial_ends_at')->label('Trial encerra')->date('d/m/Y')->placeholder('—'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\InvoicesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSubscriptions::route('/'),
            'create' => Pages\CreateSubscription::route('/create'),
            'view'   => Pages\ViewSubscription::route('/{record}'),
            'edit'   => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }
}
