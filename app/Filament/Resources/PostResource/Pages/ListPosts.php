<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use App\Models\Category;
use App\Models\SiteSetting;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('flashData')
                ->label('Flash Data')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Delete all posts?')
                ->modalDescription('This will delete all posts, post files, MCQs, reset auto increment, and set last processed category id to 0.')
                ->action(function (): void {
                    try {
                        DB::statement('SET FOREIGN_KEY_CHECKS=0');
                        DB::table('post_files')->truncate();
                        DB::table('post_questions')->truncate();
                        DB::table('posts')->truncate();
                        DB::statement('ALTER TABLE posts AUTO_INCREMENT = 1');
                        DB::statement('ALTER TABLE post_files AUTO_INCREMENT = 1');
                        DB::statement('ALTER TABLE post_questions AUTO_INCREMENT = 1');
                    } finally {
                        DB::statement('SET FOREIGN_KEY_CHECKS=1');
                    }

                    SiteSetting::query()->update(['last_processed_category_id' => 0]);

                    Notification::make()
                        ->title('All posts deleted; related data and counters reset.')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('reimport')
                ->label('Reimport')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->form([
                    Select::make('main_category_id')
                        ->label('Main category')
                        ->options(
                            Category::query()
                                ->whereNull('parent_id')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                        )
                        ->live()
                        ->searchable()
                        ->required(),
                    Select::make('subcategory_id')
                        ->label('Subcategory')
                        ->options(function (Get $get): array {
                            $parentId = $get('main_category_id');
                            if (blank($parentId)) {
                                return [];
                            }

                            return Category::query()
                                ->where('parent_id', $parentId)
                                ->whereNotNull('source_url')
                                ->where('source_url', '!=', '')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->searchable()
                        ->required()
                        ->disabled(fn (Get $get): bool => blank($get('main_category_id'))),
                    TextInput::make('max_pages')
                        ->label('Listing pages (pagination)')
                        ->numeric()
                        ->default(30)
                        ->minValue(1)
                        ->maxValue(100)
                        ->required()
                        ->helperText('One subcategory per run; older posts pages are followed up to this count.'),
                    TextInput::make('limit')
                        ->label('Max posts (optional cap)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(5000)
                        ->nullable()
                        ->helperText('Leave empty to import all posts found on crawled pages.'),
                ])
                ->action(function (array $data): void {
                    try {
                        $params = [
                            'category_id' => (int) $data['subcategory_id'],
                            'max_pages' => (int) ($data['max_pages'] ?? 30),
                        ];
                        if (filled($data['limit'] ?? null)) {
                            $params['limit'] = (int) $data['limit'];
                        }

                        $response = Http::timeout(300)->get(url('/scrape-import-posts'), $params);

                        if (! $response->successful()) {
                            throw new \RuntimeException('Import endpoint failed.');
                        }

                        $body = $response->json();
                        $saved = (int) ($body['posts_saved'] ?? 0);
                        $errors = (int) ($body['errors_count'] ?? 0);
                        $pages = (int) ($body['listing_pages_crawled'] ?? 0);
                        $reset = (bool) ($body['queue_cycle_reset'] ?? false);

                        $msg = "Import finished: {$saved} posts ({$pages} listing pages), {$errors} errors.";
                        if ($reset) {
                            $msg .= ' Queue reset to start — next cron begins from first subcategory.';
                        }

                        Notification::make()
                            ->title($msg)
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Reimport failed. Check scrape-import-posts route and subcategory source URL.')
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
