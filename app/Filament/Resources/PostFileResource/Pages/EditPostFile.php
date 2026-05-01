<?php

namespace App\Filament\Resources\PostFileResource\Pages;

use App\Filament\Resources\PostFileResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPostFile extends EditRecord
{
    protected static string $resource = PostFileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
