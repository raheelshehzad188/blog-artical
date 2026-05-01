<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Pages\Page;

class CrawlInformation extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';

    protected static string $view = 'filament.pages.crawl-information';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 99;

    protected static ?string $title = 'Crawl information';

    public static function getNavigationLabel(): string
    {
        return 'Crawl information';
    }

    protected function getViewData(): array
    {
        $settings = SiteSetting::query()->first();
        $base = rtrim(config('app.url'), '/');
        $categoriesPath = parse_url(route('scrape.import.categories', [], false), PHP_URL_PATH) ?? '/scrape-import-categories';
        $postsPath = parse_url(route('scrape.import.posts', [], false), PHP_URL_PATH) ?? '/scrape-import-posts';
        $detailPath = parse_url(route('scrape.post.detail', [], false), PHP_URL_PATH) ?? '/scrape-post-detail';

        return [
            'categoriesUrl' => route('scrape.import.categories'),
            'postsUrl' => route('scrape.import.posts'),
            'postsUrlQueued' => route('scrape.import.posts').'?max_pages=30',
            'postDetailUrl' => route('scrape.post.detail'),
            'postDetailPreviewUrl' => route('scrape.post.detail').'?preview=1',
            'postDetailPersistUrl' => route('scrape.post.detail').'?persist=1',
            'lastProcessedCategoryId' => $settings?->last_processed_category_id,
            'lastProcessedPostId' => $settings?->last_processed_post_id,
            'curlCategories' => 'curl -sS '.escapeshellarg($base.$categoriesPath),
            'curlPosts' => 'curl -sS '.escapeshellarg($base.$postsPath.'?max_pages=30'),
            'curlPostDetail' => 'curl -sS '.escapeshellarg($base.$detailPath.'?preview=1'),
            'curlPostDetailQueue' => 'curl -sS '.escapeshellarg($base.$detailPath),
            'curlPostDetailPersist' => 'curl -sS '.escapeshellarg($base.$detailPath.'?persist=1'),
        ];
    }
}
