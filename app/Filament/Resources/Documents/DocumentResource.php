<?php

namespace App\Filament\Resources\Documents;

use App\Filament\Resources\Documents\Pages\ManageDocuments;
use App\Filament\Support\AdminResource;
use App\Models\InvestmentAgreementSignature;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentResource extends AdminResource
{
    protected static ?string $model = InvestmentAgreementSignature::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-document-check';

    protected static string|\UnitEnum|null $navigationGroup =
        'Risk & Compliance';

    protected static ?string $navigationLabel = 'Signed Agreements';

    protected static ?string $modelLabel = 'Signed Agreement';

    protected static ?string $pluralModelLabel = 'Signed Agreements';

    protected static ?string $permissionResource = 'documents';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form($schema): \Filament\Schemas\Schema
    {
        return $schema->components([]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'user',
                'agreement',
            ])
            ->latest('signed_at');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('signed_at', 'desc')

            ->columns([
                TextColumn::make('signed_name')
                    ->label('Investor')
                    ->description(
                        fn (InvestmentAgreementSignature $record) =>
                            $record->user?->email ?? 'No email available'
                    )
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('agreement.title')
                    ->label('Agreement')
                    ->placeholder('Agreement unavailable')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('agreement.instrument_type')
                    ->label('Investment type')
                    ->formatStateUsing(
                        fn ($state) => Str::headline(
                            (string) $state
                        )
                    )
                    ->badge()
                    ->color('info'),

                TextColumn::make('agreement.instrument_id')
                    ->label('Investment reference')
                    ->formatStateUsing(
                        fn ($state) => $state
                            ? 'Round #' . $state
                            : '—'
                    ),

                TextColumn::make('agreement.version')
                    ->label('Version')
                    ->formatStateUsing(
                        fn ($state) => $state
                            ? 'v' . $state
                            : '—'
                    )
                    ->badge()
                    ->color('gray'),

                TextColumn::make('signed_at')
                    ->label('Date signed')
                    ->dateTime('M d, Y · h:i A')
                    ->sortable(),

                TextColumn::make('signature_status')
                    ->label('Verification')
                    ->state(
                        fn (InvestmentAgreementSignature $record) =>
                            filled($record->agreement_hash)
                            && filled($record->agreement?->content_hash)
                            && hash_equals(
                                (string) $record->agreement_hash,
                                (string) $record->agreement->content_hash
                            )
                                ? 'Hash matched'
                                : 'Review required'
                    )
                    ->badge()
                    ->color(
                        fn ($state) => $state === 'Hash matched'
                            ? 'success'
                            : 'warning'
                    ),
            ])

            ->filters([
                SelectFilter::make('instrument_type')
                    ->label('Investment type')
                    ->options([
                        'equity_round' => 'Equity',
                    ])
                    ->query(
                        fn (Builder $query, array $data) =>
                            $query->when(
                                $data['value'] ?? null,
                                fn (Builder $query, $value) =>
                                    $query->whereHas(
                                        'agreement',
                                        fn (Builder $agreement) =>
                                            $agreement->where(
                                                'instrument_type',
                                                $value
                                            )
                                    )
                            )
                    ),
            ])

            ->recordActions([
                Action::make('downloadPdf')
                ->label('Download / Print PDF')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(
                    fn (InvestmentAgreementSignature $record) =>
                        route('admin.signed-agreements.print', [
                            'signature' => $record->id,
                        ])
                )
                ->openUrlInNewTab(),
                
                ViewAction::make()
                    ->label('Open record')
                    ->icon('heroicon-o-eye')
                    ->color('primary')
                    ->modalHeading(
                        fn (InvestmentAgreementSignature $record) =>
                            $record->agreement?->title
                            ?? 'Signed Agreement'
                    )
                    ->modalWidth('7xl')

                    ->infolist([
                        Section::make('Investor information')
                            ->icon('heroicon-o-user-circle')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('signed_name')
                                    ->label('Legal name'),

                                TextEntry::make('user.email')
                                    ->label('Email address')
                                    ->placeholder('Not available'),

                                TextEntry::make('user.phone')
                                    ->label('Phone number')
                                    ->placeholder('Not available'),

                                TextEntry::make('signed_at')
                                    ->label('Signing date')
                                    ->dateTime('F j, Y · h:i:s A'),
                            ]),

                        Section::make('Agreement information')
                            ->icon('heroicon-o-document-text')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('agreement.title')
                                    ->label('Agreement title'),

                                TextEntry::make('agreement.version')
                                    ->label('Agreement version')
                                    ->formatStateUsing(
                                        fn ($state) => 'Version ' . $state
                                    ),

                                TextEntry::make('agreement.instrument_type')
                                    ->label('Investment category')
                                    ->formatStateUsing(
                                        fn ($state) => Str::headline(
                                            (string) $state
                                        )
                                    ),

                                TextEntry::make('agreement.instrument_id')
                                    ->label('Investment reference')
                                    ->formatStateUsing(
                                        fn ($state) => 'Round #' . $state
                                    ),
                            ]),

                        Section::make('Original agreement')
                            ->description(
                                'The agreement content associated with this signature.'
                            )
                            ->icon('heroicon-o-document')
                            ->schema([
                                TextEntry::make('agreement.body')
                                    ->label('')
                                    ->html()
                                    ->columnSpanFull()
                                    ->placeholder(
                                        'Agreement content is unavailable.'
                                    ),
                            ]),

                        Section::make('Investor signature')
                            ->description(
                                'The original signature image submitted by the investor.'
                            )
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                ImageEntry::make('signature_preview')
                                    ->label('Handwritten signature')
                                    ->state(
                                        function (
                                            InvestmentAgreementSignature $record
                                        ) {
                                            if (! $record->signature_path) {
                                                return null;
                                            }

                                            $disk = Storage::disk('local');

                                            if (! $disk->exists(
                                                $record->signature_path
                                            )) {
                                                return null;
                                            }

                                            $mime = $disk->mimeType(
                                                $record->signature_path
                                            );

                                            if (
                                                ! $mime
                                                || ! str_starts_with(
                                                    $mime,
                                                    'image/'
                                                )
                                            ) {
                                                return null;
                                            }

                                            $contents = $disk->get(
                                                $record->signature_path
                                            );

                                            return 'data:' . $mime
                                                . ';base64,'
                                                . base64_encode($contents);
                                        }
                                    )
                                    ->imageHeight(150)
                                    ->extraAttributes([
                                        'class' => 'bg-white rounded-xl p-4 border',
                                    ])
                                    ->columnSpanFull(),

                                TextEntry::make('signed_name')
                                    ->label('Signed by'),

                                TextEntry::make('signed_at')
                                    ->label('Signed on')
                                    ->dateTime(),
                            ]),

                        Section::make('Signature verification')
                            ->description(
                                'Integrity information for the signed agreement.'
                            )
                            ->icon('heroicon-o-shield-check')
                            ->columns(1)
                            ->schema([
                                TextEntry::make('verification_result')
                                    ->label('Agreement integrity')
                                    ->state(
                                        function (
                                            InvestmentAgreementSignature $record
                                        ) {
                                            if (
                                                blank($record->agreement_hash)
                                                || blank(
                                                    $record->agreement?->content_hash
                                                )
                                            ) {
                                                return 'Unable to verify — missing hash';
                                            }

                                            return hash_equals(
                                                (string) $record->agreement_hash,
                                                (string) $record->agreement->content_hash
                                            )
                                                ? 'Verified — agreement hash matches'
                                                : 'Warning — agreement hash differs';
                                        }
                                    )
                                    ->badge()
                                    ->color(
                                        fn ($state) =>
                                            str_starts_with(
                                                (string) $state,
                                                'Verified'
                                            )
                                                ? 'success'
                                                : 'warning'
                                    ),

                                TextEntry::make('agreement_hash')
                                    ->label('Signed agreement hash')
                                    ->copyable()
                                    ->fontFamily('mono')
                                    ->columnSpanFull(),

                                TextEntry::make('ip_address')
                                    ->label('IP address')
                                    ->placeholder('Not recorded'),

                                TextEntry::make('user_agent')
                                    ->label('Browser / device')
                                    ->placeholder('Not recorded')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ])

            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDocuments::route('/'),
        ];
    }
}
