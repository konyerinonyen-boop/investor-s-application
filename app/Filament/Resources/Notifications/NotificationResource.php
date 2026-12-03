<?php

namespace App\Filament\Resources\Notifications;

use App\Filament\Resources\Notifications\Pages\ManageNotifications;
use App\Filament\Support\AdminResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

class NotificationResource extends AdminResource
{
    protected static ?string $model = DatabaseNotification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Access';

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?string $modelLabel = 'notification';

    protected static ?string $pluralModelLabel = 'notifications';

    protected static ?string $permissionResource = 'notifications';

    public static function form(Schema $schema): Schema
    {
        // Notifications are sent from the dedicated Send Notification action.
        // Existing notification content is intentionally immutable.
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('recipient')
                    ->label('Recipient')
                    ->state(fn (DatabaseNotification $record): string =>
                        $record->notifiable && method_exists($record->notifiable, 'getFilamentName')
                            ? $record->notifiable->getFilamentName()
                            : ($record->notifiable?->email ?? 'Deleted account')
                    )
                    ->description(fn (DatabaseNotification $record): ?string =>
                        $record->notifiable?->email
                    )
                    ->weight('semibold'),

                TextColumn::make('data.title')
                    ->label('Notification')
                    ->searchable()
                    ->wrap()
                    ->weight('semibold'),

                TextColumn::make('data.message')
                    ->label('Message')
                    ->limit(75)
                    ->wrap(),

                TextColumn::make('data.type')
                    ->label('Category')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'success' => 'success',
                        'warning' => 'warning',
                        'error' => 'danger',
                        default => 'info',
                    }),

                TextColumn::make('read_status')
                    ->label('Delivery status')
                    ->state(fn (DatabaseNotification $record): string =>
                        $record->read_at ? 'Read' : 'Unread'
                    )
                    ->badge()
                    ->color(fn (string $state): string =>
                        $state === 'Read' ? 'success' : 'warning'
                    ),

                TextColumn::make('created_at')
                    ->label('Sent')
                    ->dateTime()
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Notification category')
                    ->options([
                        'info' => 'Information',
                        'success' => 'Success',
                        'warning' => 'Warning',
                        'error' => 'Important',
                    ])
                    ->query(fn (Builder $query, array $data): Builder =>
                        filled($data['value'] ?? null)
                            ? $query->where('data->type', $data['value'])
                            : $query
                    ),

                SelectFilter::make('read_status')
                    ->label('Read status')
                    ->options([
                        'unread' => 'Unread',
                        'read' => 'Read',
                    ])
                    ->query(fn (Builder $query, array $data): Builder =>
                        match ($data['value'] ?? null) {
                            'unread' => $query->whereNull('read_at'),
                            'read' => $query->whereNotNull('read_at'),
                            default => $query,
                        }
                    ),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('Delete')
                    ->modalHeading('Delete notification')
                    ->modalDescription('This permanently removes this notification from the recipient’s history.')
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->requiresConfirmation(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNotifications::route('/'),
        ];
    }
}
