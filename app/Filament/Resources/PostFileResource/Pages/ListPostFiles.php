<?php

namespace App\Filament\Resources\PostFileResource\Pages;

use App\Filament\Resources\PostFileResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPostFiles extends ListRecords
{
    protected static string $resource = PostFileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
