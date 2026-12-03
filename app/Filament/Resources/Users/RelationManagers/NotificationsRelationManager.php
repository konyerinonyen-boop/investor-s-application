<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Support\AdminResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;

class NotificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'notifications';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('data.title')
                    ->label('Notification')
                    ->weight('semibold')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('data.message')
                    ->label('Message')
                    ->limit(90)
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

                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (DatabaseNotification $record): string =>
                        $record->read_at ? 'Read' : 'Unread'
                    )
                    ->badge()
                    ->color(fn (string $state): string =>
                        $state === 'Read' ? 'success' : 'warning'
                    ),

                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime()
                    ->since(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return AdminResource::userHasPermission('view notifications');
    }
}
