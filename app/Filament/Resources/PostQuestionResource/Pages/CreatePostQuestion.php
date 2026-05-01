<?php

namespace App\Filament\Resources\PostQuestionResource\Pages;

use App\Filament\Resources\PostQuestionResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreatePostQuestion extends CreateRecord
{
    protected static string $resource = PostQuestionResource::class;
}
