<?php

namespace App\Filament\Resources\InvestmentAgreements\Pages;

use App\Filament\Resources\InvestmentAgreements\InvestmentAgreementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ManageInvestmentAgreements extends ListRecords
{
    protected static string $resource = InvestmentAgreementResource::class;

    protected static ?string $title = 'Investment Agreements';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Create agreement')
                ->icon('heroicon-o-plus')
                ->color('primary'),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Manage legal agreements, versions, and investor acceptance across your equity rounds.';
    }
}
