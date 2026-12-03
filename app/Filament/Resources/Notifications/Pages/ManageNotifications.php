<?php

namespace App\Filament\Resources\Notifications\Pages;

use App\Filament\Resources\Notifications\NotificationResource;
use App\Models\User;
use App\Notifications\InvestorNotification;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\DB;

class ManageNotifications extends ManageRecords
{
    protected static string $resource = NotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendNotification')
                ->label('Send notification')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->modalHeading('Send an investor notification')
                ->modalDescription('The notification will appear in the selected investor’s in-app notification centre.')
                ->modalSubmitActionLabel('Send notification')
                ->schema([
                    Select::make('user_id')
                        ->label('Recipient')
                        ->placeholder('Search for an investor')
                        ->searchable()
                        ->required()
                        ->options(fn (): array => User::query()
                            ->orderBy('first_name')
                            ->orderBy('last_name')
                            ->get()
                            ->mapWithKeys(fn (User $user): array => [
                                $user->id => trim($user->first_name.' '.$user->last_name).' — '.$user->email,
                            ])
                            ->all())
                        ->columnSpanFull(),

                    TextInput::make('title')
                        ->label('Notification title')
                        ->placeholder('e.g. Your wallet has been funded')
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),

                    Textarea::make('message')
                        ->label('Message')
                        ->placeholder('Write a clear, helpful message for the investor...')
                        ->required()
                        ->rows(5)
                        ->maxLength(2000)
                        ->columnSpanFull(),

                    Select::make('type')
                        ->label('Notification category')
                        ->options([
                            'info' => 'Information',
                            'success' => 'Success',
                            'warning' => 'Warning',
                            'error' => 'Important',
                        ])
                        ->default('info')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $user = User::query()->findOrFail($data['user_id']);

                    DB::transaction(function () use ($user, $data): void {
                        $user->notify(new InvestorNotification(
                            title: $data['title'],
                            message: $data['message'],
                            type: $data['type'],
                        ));
                    })
                    ;

                    \Filament\Notifications\Notification::make()
                        ->title('Notification sent')
                        ->body('Your message has been added to '.$user->getFilamentName().'’s notification centre.')
                        ->success()
                        ->send();
                })
                ->visible(fn (): bool => NotificationResource::userHasPermission('create notifications')),
        ];
    }
}
