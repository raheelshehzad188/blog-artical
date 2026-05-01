<?php

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('flashData')
                ->label('Flash Data')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Delete all categories?')
                ->modalDescription('This will delete all categories and reset auto increment.')
                ->action(function (): void {
                    try {
                        DB::statement('SET FOREIGN_KEY_CHECKS=0');
                        DB::table('categories')->truncate();
                        DB::statement('ALTER TABLE categories AUTO_INCREMENT = 1');
                    } finally {
                        DB::statement('SET FOREIGN_KEY_CHECKS=1');
                    }

                    Notification::make()
                        ->title('All categories deleted and auto increment reset.')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('reimport')
                ->label('Reimport')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->action(function (): void {
                    try {
                        $response = Http::timeout(120)->get(url('/scrape-import-categories'));

                        if (! $response->successful()) {
                            throw new \RuntimeException('Import endpoint failed.');
                        }

                        $data = $response->json();
                        $mainCount = (int) ($data['total_main_categories'] ?? 0);
                        $subCount = (int) ($data['total_subcategories'] ?? 0);

                        Notification::make()
                            ->title("Reimport complete: {$mainCount} main, {$subCount} subcategories.")
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Reimport failed. Please check scraper route.')
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
