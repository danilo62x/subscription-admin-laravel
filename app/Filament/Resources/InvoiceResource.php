<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Models\Invoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Receita';
    protected static ?string $navigationLabel = 'Faturas';
    protected static ?string $modelLabel = 'Fatura';
    protected static ?string $pluralModelLabel = 'Faturas';
    protected static ?int $navigationSort = 3;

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

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'subscription.customer.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cliente' => $record->subscription?->customer?->name ?? '—',
            'Valor'   => 'R$ ' . number_format((float) $record->amount, 2, ',', '.'),
            'Status'  => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getModel()::where('status', 'pending')->count();
        $overdue = static::getModel()::where('status', 'overdue')->count();
        $total   = $pending + $overdue;
        return $total > 0 ? (string) $total : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da fatura')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label('Número')
                            ->default(fn (): string => 'INV-' . strtoupper(Str::random(8)))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\Select::make('subscription_id')
                            ->label('Assinatura')
                            ->relationship('subscription', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => ($record->customer?->name ?? '—') . ' — ' . ($record->plan?->name ?? '—'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Valor')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->minValue(0),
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
                Tables\Columns\TextColumn::make('number')
                    ->label('Número')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable(),
                Tables\Columns\TextColumn::make('subscription.customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('subscription.plan.name')
                    ->label('Plano')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (Invoice $record): string => $record->status !== 'paid' && $record->due_at && $record->due_at->isPast() ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Pago em')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('subscription.plan')
                    ->label('Plano')
                    ->relationship('subscription.plan', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('overdue_unpaid')
                    ->label('Vencidas não pagas')
                    ->query(fn (Builder $query): Builder => $query->where('status', '!=', 'paid')->whereDate('due_at', '<', now()))
                    ->toggle(),
                Tables\Filters\Filter::make('due_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Vencimento de'),
                        Forms\Components\DatePicker::make('until')->label('Vencimento até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('due_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('due_at', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'Vencimento de: ' . $data['from'];
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Vencimento até: ' . $data['until'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('markPaid')
                    ->label('Marcar paga')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Invoice $record): bool => $record->status !== 'paid')
                    ->action(function (Invoice $record): void {
                        $record->update(['status' => 'paid', 'paid_at' => now()->toDateString()]);
                        Notification::make()->title('Fatura marcada como paga')->success()->send();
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
                    Tables\Actions\BulkAction::make('markPaid')
                        ->label('Marcar como paga')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'paid', 'paid_at' => now()->toDateString()]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Faturas marcadas como pagas')->success()->send()),
                    Tables\Actions\BulkAction::make('markOverdue')
                        ->label('Marcar vencida')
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
            ->defaultSort('due_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Fatura')
                        ->schema([
                            Infolists\Components\TextEntry::make('number')->label('Número')->weight('bold')->copyable(),
                            Infolists\Components\TextEntry::make('subscription.customer.name')->label('Cliente')->placeholder('—'),
                            Infolists\Components\TextEntry::make('subscription.plan.name')->label('Plano')->badge()->color('primary'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('due_at')->label('Vencimento')->date('d/m/Y'),
                            Infolists\Components\TextEntry::make('paid_at')->label('Pago em')->date('d/m/Y')->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Valor')
                        ->schema([
                            Infolists\Components\TextEntry::make('amount')
                                ->label('Valor')
                                ->money('BRL')
                                ->size('lg')
                                ->weight('bold')
                                ->color('success'),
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view'   => Pages\ViewInvoice::route('/{record}'),
            'edit'   => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
