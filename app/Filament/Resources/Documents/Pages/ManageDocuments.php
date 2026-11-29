<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use Filament\Resources\Pages\ListRecords;

class ManageDocuments extends ListRecords
{
    protected static string $resource = DocumentResource::class;

    protected static ?string $title = 'Signed Agreements';

    public function getSubheading(): ?string
    {
        return 'A secure register of investor agreements, signatures and signing records.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
