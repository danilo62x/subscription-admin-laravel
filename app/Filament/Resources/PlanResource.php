<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PlanResource\Pages;
use App\Models\Plan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Receita';
    protected static ?string $navigationLabel = 'Planos';
    protected static ?string $modelLabel = 'Plano';
    protected static ?string $pluralModelLabel = 'Planos';
    protected static ?int $navigationSort = 1;

    protected const INTERVALS = [
        'monthly' => 'Mensal',
        'annual'  => 'Anual',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'slug', 'description'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Intervalo' => self::INTERVALS[$record->interval] ?? $record->interval,
            'Preço'     => 'R$ ' . number_format((float) $record->price, 2, ',', '.'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('is_active', true)->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Informações do plano')
                            ->description('Nome, slug e descrição pública do plano.')
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('name')
                                        ->label('Nome')
                                        ->required()
                                        ->maxLength(100)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                    Forms\Components\TextInput::make('slug')
                                        ->label('Slug')
                                        ->required()
                                        ->unique(ignoreRecord: true)
                                        ->maxLength(100)
                                        ->prefixIcon('heroicon-o-link'),
                                ]),
                                Forms\Components\Textarea::make('description')
                                    ->label('Descrição')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Section::make('Funcionalidades')
                            ->icon('heroicon-o-check-badge')
                            ->schema([
                                Forms\Components\Repeater::make('features')
                                    ->label('')
                                    ->schema([
                                        Forms\Components\TextInput::make('feature')
                                            ->label('Funcionalidade')
                                            ->required()
                                            ->placeholder('Ex.: Acesso ilimitado'),
                                    ])
                                    ->defaultItems(3)
                                    ->addActionLabel('Adicionar funcionalidade')
                                    ->reorderableWithButtons()
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['feature'] ?? 'Nova funcionalidade')
                                    ->dehydrateStateUsing(fn (array $state): array => array_values(array_map(
                                        fn ($item): string => $item['feature'] ?? '',
                                        $state
                                    )))
                                    ->afterStateHydrated(function ($state, callable $set): void {
                                        if (is_array($state) && isset($state[0]) && is_string($state[0])) {
                                            $set('features', array_map(fn ($f): array => ['feature' => $f], $state));
                                        }
                                    }),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Preço & cobrança')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Preço')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->minValue(0),
                                Forms\Components\Select::make('interval')
                                    ->label('Intervalo')
                                    ->options(self::INTERVALS)
                                    ->default('monthly')
                                    ->native(false)
                                    ->required(),
                                Forms\Components\TextInput::make('trial_days')
                                    ->label('Dias de trial')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->suffix('dias'),
                            ]),
                        Forms\Components\Section::make('Publicação')
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Plano ativo')
                                    ->default(true)
                                    ->helperText('Planos inativos não aparecem na página de preços.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Plano')
                    ->description(fn (Plan $record): string => $record->slug)
                    ->searchable(['name', 'slug'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('interval')
                    ->label('Intervalo')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'annual' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => self::INTERVALS[$state] ?? $state),
                Tables\Columns\TextColumn::make('price')
                    ->label('Preço')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\TextColumn::make('trial_days')
                    ->label('Trial')
                    ->suffix(' dias')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('subscriptions_count')
                    ->label('Assinaturas')
                    ->counts('subscriptions')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Ativo'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('interval')
                    ->label('Intervalo')
                    ->options(self::INTERVALS),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativo'),
                Tables\Filters\Filter::make('trial')
                    ->label('Com período de trial')
                    ->query(fn (Builder $query): Builder => $query->where('trial_days', '>', 0))
                    ->toggle(),
                Tables\Filters\Filter::make('price')
                    ->form([
                        Forms\Components\TextInput::make('price_from')->label('Preço de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('price_to')->label('Preço até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['price_from'], fn (Builder $q, $v): Builder => $q->where('price', '>=', $v))
                            ->when($data['price_to'], fn (Builder $q, $v): Builder => $q->where('price', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['price_from'] ?? null) {
                            $indicators[] = 'A partir de R$ ' . $data['price_from'];
                        }
                        if ($data['price_to'] ?? null) {
                            $indicators[] = 'Até R$ ' . $data['price_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->excludeAttributes(['slug'])
                        ->beforeReplicaSaved(function (Plan $replica): void {
                            $replica->slug = $replica->slug . '-copia-' . random_int(100, 999);
                            $replica->name = $replica->name . ' (cópia)';
                            $replica->is_active = false;
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Planos ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('price', 'asc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Plano')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('description')->label('Descrição')->placeholder('—'),
                            Infolists\Components\TextEntry::make('slug')->label('Slug')->copyable(),
                        ]),
                    Infolists\Components\Section::make('Valores')
                        ->schema([
                            Infolists\Components\TextEntry::make('price')->label('Preço')->money('BRL')->weight('bold')->color('success'),
                            Infolists\Components\TextEntry::make('interval')
                                ->label('Intervalo')
                                ->badge()
                                ->color(fn (string $state): string => $state === 'annual' ? 'info' : 'gray')
                                ->formatStateUsing(fn (string $state): string => self::INTERVALS[$state] ?? $state),
                            Infolists\Components\TextEntry::make('trial_days')->label('Dias de trial')->suffix(' dias'),
                            Infolists\Components\IconEntry::make('is_active')->label('Ativo')->boolean(),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Funcionalidades')
                    ->schema([
                        Infolists\Components\TextEntry::make('features')
                            ->label('')
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->placeholder('Nenhuma funcionalidade cadastrada.'),
                    ]),
                Infolists\Components\Section::make('Estatísticas')
                    ->schema([
                        Infolists\Components\TextEntry::make('subscriptions_count')
                            ->label('Total de assinaturas')
                            ->state(fn (Plan $record): int => $record->subscriptions()->count())
                            ->badge()
                            ->color('primary'),
                        Infolists\Components\TextEntry::make('active_subscriptions')
                            ->label('Assinaturas ativas')
                            ->state(fn (Plan $record): int => $record->subscriptions()->where('status', 'active')->count())
                            ->badge()
                            ->color('success'),
                    ])
                    ->columns(4),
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
            'index'  => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'view'   => Pages\ViewPlan::route('/{record}'),
            'edit'   => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}
