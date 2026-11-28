<?php

namespace App\Filament\Resources\InvestmentAgreements;

use App\Filament\Support\AdminResource;
use App\Models\EquityRound;
use App\Models\InvestmentAgreement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification as LaravelNotification;
use Filament\Notifications\Notification;
use UnitEnum;

class InvestmentAgreementResource extends AdminResource
{
    protected static ?string $model = InvestmentAgreement::class;

    protected static ?string $permissionResource = 'investment agreement';
    protected static string|UnitEnum|null $navigationGroup = 'Risk & Compliance';

    protected static ?string $navigationLabel = 'Investment Agreements';

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-document-check';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Investment Agreement';

    protected static ?string $pluralModelLabel = 'Investment Agreements';

    /**
     * Agreement creation and editing form.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Agreement details')
                ->description(
                    'Create the legal agreement investors must review and accept before investing.'
                )
                ->icon('heroicon-o-document-text')
                ->columns(2)
                ->schema([
                    TextInput::make('instrument_type')
                        ->label('Agreement category')
                        ->default('equity_round')
                        ->disabled()
                        ->dehydrated()
                        ->required(),

                    Select::make('instrument_id')
                        ->label('Equity round')
                        ->options(fn () => EquityRound::query()
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(fn (EquityRound $round) => [
                                $round->id => 'Equity Round #' . $round->id,
                            ])
                            ->toArray())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->helperText(
                            'Select the equity round this agreement belongs to.'
                        ),

                    TextInput::make('title')
                        ->label('Agreement title')
                        ->placeholder('Investor Subscription Agreement')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    RichEditor::make('body')
                        ->label('Agreement content')
                        ->placeholder(
                            'Write or paste the full investment agreement here...'
                        )
                        ->required()
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'underline',
                            'strike',
                            'h2',
                            'h3',
                            'bulletList',
                            'orderedList',
                            'blockquote',
                            'link',
                            'undo',
                            'redo',
                        ])
                        ->columnSpanFull(),

                    Toggle::make('is_active')
                        ->label('Activate this agreement')
                        ->helperText(
                            'When activated, the previous active agreement for this round will be deactivated.'
                        )
                        ->default(true)
                        ->columnSpanFull(),
                ]),

            Section::make('Version & verification')
                ->description(
                    'Version numbers and content fingerprints should be generated automatically.'
                )
                ->icon('heroicon-o-shield-check')
                ->columns(2)
                ->schema([
                    TextInput::make('version')
                        ->label('Agreement version')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Generated automatically'),

                    TextInput::make('content_hash')
                        ->label('Content fingerprint')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Generated automatically')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * Agreements table.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Agreement')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(
                        fn (InvestmentAgreement $record): string =>
                            'Version ' . $record->version
                    ),

                TextColumn::make('instrument_id')
                    ->label('Equity round')
                    ->formatStateUsing(
                        fn ($state): string => 'Round #' . $state
                    )
                    ->sortable(),

                TextColumn::make('version')
                    ->label('Version')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                TextColumn::make('signatures_count')
                    ->label('Investors signed')
                    ->counts('signatures')
                    ->badge()
                    ->color('success'),

                TextColumn::make('content_hash')
                    ->label('Content fingerprint')
                    ->formatStateUsing(
                        fn ($state): string =>
                            $state ? Str::limit($state, 18) : 'Not generated'
                    )
                    ->copyable()
                    ->tooltip(fn ($state) => $state)
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Agreement status')
                    ->options([
                        1 => 'Active',
                        0 => 'Archived',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('View')
                    ->icon('heroicon-o-eye'),

                Action::make('activate')
                    ->label('Activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Activate this agreement?')
                    ->modalDescription(
                        'The currently active agreement for this equity round will be deactivated.'
                    )
                    ->visible(
                        fn (InvestmentAgreement $record): bool =>
                            ! $record->is_active
                    )
                    ->action(function (InvestmentAgreement $record): void {
                        DB::transaction(function () use ($record): void {
                            InvestmentAgreement::query()
                                ->where(
                                    'instrument_type',
                                    $record->instrument_type
                                )
                                ->where(
                                    'instrument_id',
                                    $record->instrument_id
                                )
                                ->lockForUpdate()
                                ->update([
                                    'is_active' => false,
                                ]);

                            $record->update([
                                'is_active' => true,
                            ]);
                        });

                        Notification::make()
                            ->title('Agreement activated')
                            ->body(
                                'This agreement is now active for its equity round.'
                            )
                            ->success()
                            ->send();
                    }),

                Action::make('reuse')
                    ->label('Reuse for another round')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->schema([
                        Select::make('target_round_id')
                            ->label('Destination equity round')
                            ->options(fn () => EquityRound::query()
                                ->orderBy('id')
                                ->get()
                                ->mapWithKeys(fn (EquityRound $round) => [
                                    $round->id => 'Equity Round #' . $round->id,
                                ])
                                ->toArray())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText(
                                'A separate agreement version will be created for the selected round.'
                            ),
                    ])
                    ->action(function (
                        InvestmentAgreement $record,
                        array $data
                    ): void {
                        $roundId = (int) $data['target_round_id'];

                        if (
                            (int) $record->instrument_id === $roundId
                            && $record->instrument_type === 'equity_round'
                        ) {
                            Notification::make()
                                ->title('Same equity round selected')
                                ->body(
                                    'Choose a different equity round to reuse this agreement.'
                                )
                                ->warning()
                                ->send();

                            return;
                        }

                        $activeAgreementExists =
                            InvestmentAgreement::query()
                                ->where(
                                    'instrument_type',
                                    'equity_round'
                                )
                                ->where('instrument_id', $roundId)
                                ->where('is_active', true)
                                ->exists();

                        if ($activeAgreementExists) {
                            Notification::make()
                                ->title('Active agreement already exists')
                                ->body(
                                    'The destination round already has an active agreement. Archive or deactivate it first.'
                                )
                                ->warning()
                                ->send();

                            return;
                        }

                        DB::transaction(function () use (
                            $record,
                            $roundId
                        ): void {
                            $nextVersion =
                                InvestmentAgreement::query()
                                    ->where(
                                        'instrument_type',
                                        'equity_round'
                                    )
                                    ->where('instrument_id', $roundId)
                                    ->max('version') + 1;

                            $copy = $record->replicate();

                            $copy->instrument_type = 'equity_round';
                            $copy->instrument_id = $roundId;
                            $copy->version = $nextVersion;
                            $copy->is_active = true;

                            // Hash the same HTML body stored in the agreement.
                            $copy->content_hash = hash(
                                'sha256',
                                (string) $copy->body
                            );

                            $copy->save();
                        });

                        Notification::make()
                            ->title('Agreement reused successfully')
                            ->body(
                                "A new agreement version was created for Equity Round #{$roundId}."
                            )
                            ->success()
                            ->send();
                    }),

                DeleteAction::make()
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(
                        fn (InvestmentAgreement $record): bool =>
                            ! $record->signatures()->exists()
                    ),
            ])
            ->toolbarActions([]);
    }

    /**
     * Resource pages.
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageInvestmentAgreements::route('/'),
            'create' => Pages\CreateInvestmentAgreement::route('/create'),
        ];
    }

    /**
     * Query with signature counts.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('signatures');
    }
}
