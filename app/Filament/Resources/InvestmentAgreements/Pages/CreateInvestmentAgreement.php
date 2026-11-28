<?php

namespace App\Filament\Resources\InvestmentAgreements\Pages;

use App\Filament\Resources\InvestmentAgreements\InvestmentAgreementResource;
use App\Models\InvestmentAgreement;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateInvestmentAgreement extends CreateRecord
{
    protected static string $resource = InvestmentAgreementResource::class;

    protected static ?string $title = 'Create Investment Agreement';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['instrument_type'] = 'equity_round';

        $data['version'] = InvestmentAgreement::query()
            ->where('instrument_type', $data['instrument_type'])
            ->where('instrument_id', $data['instrument_id'])
            ->max('version') + 1;

        $data['content_hash'] = hash(
            'sha256',
            (string) $data['body']
        );

        return $data;
    }

    /**
     * Create the agreement safely.
     *
     * If this agreement is active, deactivate the previous active
     * agreement for the same equity round before saving it.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            if ($data['is_active'] ?? false) {
                InvestmentAgreement::query()
                    ->where(
                        'instrument_type',
                        $data['instrument_type']
                    )
                    ->where(
                        'instrument_id',
                        $data['instrument_id']
                    )
                    ->lockForUpdate()
                    ->update([
                        'is_active' => false,
                    ]);
            }

            return static::getModel()::create($data);
        });
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Investment agreement created successfully';
    }

    protected function getRedirectUrl(): string
    {
        return InvestmentAgreementResource::getUrl('index');
    }
}
