<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Http;
use Throwable;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('recrawl')
                ->label('Recrawl from source')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->visible(fn (): bool => filled($this->record->source_url))
                ->requiresConfirmation()
                ->modalHeading('Recrawl from source?')
                ->modalDescription('Replaces content, featured image, PDF links and MCQs from the source URL.')
                ->action(function (): void {
                    try {
                        $response = Http::timeout(300)->get(url('/scrape-post-detail'), [
                            'post_id' => $this->record->id,
                            'persist' => 1,
                        ]);
                        if (! $response->successful()) {
                            throw new \RuntimeException('HTTP '.$response->status());
                        }
                        $body = $response->json();
                        $this->record->refresh();
                        $this->fillForm();

                        Notification::make()
                            ->title('Recrawl finished')
                            ->body(
                                'MCQs: '.($body['questions_count'] ?? 0)
                                .', files: '.count($body['file_urls'] ?? [])
                            )
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Recrawl failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
