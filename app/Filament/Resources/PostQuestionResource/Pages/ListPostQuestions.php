<?php

namespace App\Filament\Resources\PostQuestionResource\Pages;

use App\Filament\Resources\PostQuestionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPostQuestions extends ListRecords
{
    protected static string $resource = PostQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
