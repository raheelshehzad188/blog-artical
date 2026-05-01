<?php

namespace App\Filament\Resources\PostQuestionResource\Pages;

use App\Filament\Resources\PostQuestionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPostQuestion extends EditRecord
{
    protected static string $resource = PostQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
