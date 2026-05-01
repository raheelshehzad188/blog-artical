<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Models\PostFile;
use App\Models\PostQuestion;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\HttpClient;

class ScrapeController extends Controller
{
    private function upsertCategory(string $name, ?int $parentId, ?string $sourceUrl): Category
    {
        $category = Category::query()
            ->where('name', $name)
            ->where('parent_id', $parentId)
            ->first();

        if (! $category) {
            $category = new Category;
        }

        $category->name = $name;
        $category->slug = Str::slug($name);
        $category->description = $name;
        $category->source_url = filled($sourceUrl) ? trim((string) $sourceUrl) : null;
        $category->parent_id = $parentId;
        $category->save();

        return $category;
    }

    public function scrapeDemo()
    {
        // TODO: Replace this with your target URL.
        $url = 'https://www.ikhtibaraty.com/';

        $browser = new HttpBrowser(HttpClient::create());
        $crawler = $browser->request('GET', $url);

        $title = trim($crawler->filter('title')->count() ? $crawler->filter('title')->text() : '');

        $menuLinks = $crawler->filter('.menu-bar li a')->each(function ($node): ?array {
            $text = trim($node->text());
            $href = trim((string) $node->attr('href'));

            if ($text === '' || $href === '') {
                return null;
            }

            return [
                'text' => $text,
                'href' => $href,
            ];
        });

        $menuLinks = array_values(array_filter($menuLinks));

        return response()->json([
            'url' => $url,
            'title' => $title,
            'menu_links' => $menuLinks,
        ]);
    }

    public function importMenuCategories()
    {
        // Hardcode your target URL here.
        $url = 'https://www.ikhtibaraty.com/';

        $browser = new HttpBrowser(HttpClient::create());
        $crawler = $browser->request('GET', $url);

        $imported = [];
        $seenMainSlugs = [];

        $crawler->filter('nav.menu-bar > ul > li.sub-menu')->each(function (Crawler $li) use (&$imported, &$seenMainSlugs): void {
            $mainAnchor = $li->children('a')->first();

            if (! $mainAnchor->count()) {
                return;
            }

            $mainName = trim($mainAnchor->text());
            $mainHref = trim((string) $mainAnchor->attr('href'));
            if ($mainName === '') {
                return;
            }

            $mainSlug = Str::slug($mainName);
            if (isset($seenMainSlugs[$mainSlug])) {
                return;
            }
            $seenMainSlugs[$mainSlug] = true;

            $mainCategory = $this->upsertCategory($mainName, null, $mainHref);

            $subImported = [];

            $subMenu = $li->children('ul.subMenu')->first();

            if (! $subMenu->count()) {
                $imported[] = [
                    'id' => $mainCategory->id,
                    'name' => $mainCategory->name,
                    'slug' => $mainCategory->slug,
                    'subcategories' => $subImported,
                ];

                return;
            }

            $subMenu->filter('li > a')->each(function (Crawler $subAnchor) use ($mainCategory, &$subImported): void {
                $subName = trim($subAnchor->text());
                $subHref = trim((string) $subAnchor->attr('href'));

                if ($subName === '') {
                    return;
                }

                $subCategory = $this->upsertCategory($subName, $mainCategory->id, $subHref);

                $subImported[] = [
                    'id' => $subCategory->id,
                    'name' => $subCategory->name,
                    'slug' => $subCategory->slug,
                    'source_url' => $subCategory->source_url,
                ];
            });

            $imported[] = [
                'id' => $mainCategory->id,
                'name' => $mainCategory->name,
                'slug' => $mainCategory->slug,
                'source_url' => $mainCategory->source_url,
                'subcategories' => $subImported,
            ];
        });

        return response()->json([
            'source' => $url,
            'imported_categories' => $imported,
            'total_main_categories' => count($imported),
            'total_subcategories' => array_sum(array_map(fn ($item) => count($item['subcategories']), $imported)),
        ]);
    }

    /**
     * One HTTP hit = one subcategory queue item: all listing pages up to `max_pages`, then advance pointer.
     * When the last subcategory (highest id) finishes, `last_processed_category_id` is set to 0 for the next cycle.
     *
     * Query: category_id (optional, fixed category), limit (optional cap on posts), max_pages (default 30, max 100),
     *        preview=1 (no DB / no pointer updates).
     */
    public function importPosts(Request $request)
    {
        $categoryId = $request->query('category_id');
        $preview = $request->boolean('preview');

        $limitRaw = $request->query('limit');
        $limit = ($limitRaw === null || $limitRaw === '')
            ? null
            : min(5000, max(1, (int) $limitRaw));

        $maxPages = min(100, max(1, (int) $request->query('max_pages', 30)));

        $query = Category::query()
            ->whereNotNull('source_url')
            ->where('source_url', '!=', '')
            ->whereNotNull('parent_id');

        $settings = SiteSetting::query()->first();
        if (! $settings) {
            $settings = SiteSetting::query()->create([
                'site_name' => 'Arabic Blog',
                'logo_url' => null,
                'primary_color' => '#0f766e',
                'accent_color' => '#f59e0b',
                'text_color' => '#111827',
                'background_color' => '#f8fafc',
                'last_processed_category_id' => 0,
                'last_processed_post_id' => 0,
            ]);
        }

        if (filled($categoryId)) {
            $category = (clone $query)->whereKey((int) $categoryId)->first();
            if (! $category) {
                return response()->json([
                    'message' => 'Category not found or missing source_url.',
                ], 404);
            }
        } else {
            $lastProcessedId = (int) ($settings->last_processed_category_id ?? 0);
            $category = (clone $query)
                ->where('id', '>', $lastProcessedId)
                ->orderBy('id')
                ->first();

            if (! $category) {
                $settings->last_processed_category_id = 0;
                $settings->save();

                $category = (clone $query)
                    ->orderBy('id')
                    ->first();
            }
        }

        if (! $category) {
            return response()->json([
                'message' => 'No categories with source_url found. Import categories first or pass category_id.',
                'posts' => [],
            ], 422);
        }

        $listingUrl = $this->resolveListingUrl($category->source_url);
        if ($listingUrl === null) {
            return response()->json([
                'message' => 'Category source_url is relative or empty. Save a full https URL, or set SCRAPER_BASE_URL in .env.',
                'category_id' => $category->id,
            ], 422);
        }

        $browser = new HttpBrowser(HttpClient::create([
            'timeout' => 180,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (compatible; ArabicBlogImporter/1.0)',
                'Accept-Language' => 'ar,en;q=0.9',
            ],
        ]));

        $errors = [];
        $summaries = [];
        $listingPagesCrawled = 0;

        try {
            [$summaries, $listingPagesCrawled] = $this->collectListingPostSummariesMultiPage($browser, $listingUrl, $maxPages);
            if ($limit !== null) {
                $summaries = array_slice($summaries, 0, $limit);
            }
        } catch (\Throwable $e) {
            $errors[] = [
                'category_id' => $category->id,
                'listing_url' => $listingUrl,
                'error' => $e->getMessage(),
            ];
        }

        if ($preview) {
            return response()->json([
                'preview' => true,
                'processed_category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'source_url' => $category->source_url,
                ],
                'listing_url' => $listingUrl,
                'max_pages' => $maxPages,
                'listing_pages_crawled' => $listingPagesCrawled,
                'limit' => $limit,
                'total_returned' => count($summaries),
                'posts' => $summaries,
                'errors' => $errors,
            ]);
        }

        $saved = [];
        foreach ($summaries as $row) {
            try {
                $post = $this->upsertPostFromListingRow($category, $row);
                $saved[] = [
                    'id' => $post->id,
                    'category_id' => $category->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'source_url' => $post->source_url,
                    'featured_image' => $post->featured_image,
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'source_url' => $row['source_url'] ?? null,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $queueCycleReset = false;
        if (! filled($categoryId)) {
            $maxCategoryId = (clone $query)->max('id');
            if ($maxCategoryId !== null && (int) $category->id === (int) $maxCategoryId) {
                $settings->last_processed_category_id = 0;
                $queueCycleReset = true;
            } else {
                $settings->last_processed_category_id = $category->id;
            }
            $settings->save();
        }

        return response()->json([
            'processed_category' => [
                'id' => $category->id,
                'name' => $category->name,
                'source_url' => $category->source_url,
            ],
            'listing_url' => $listingUrl,
            'max_pages' => $maxPages,
            'listing_pages_crawled' => $listingPagesCrawled,
            'last_processed_category_id' => (int) $settings->last_processed_category_id,
            'queue_cycle_reset' => $queueCycleReset,
            'limit' => $limit,
            'posts_saved' => count($saved),
            'posts' => $saved,
            'errors_count' => count($errors),
            'errors' => $errors,
        ]);
    }

    private function resolveListingUrl(?string $sourceUrl): ?string
    {
        if (! filled($sourceUrl)) {
            return null;
        }

        $raw = trim((string) $sourceUrl);
        if (preg_match('~^https?://~i', $raw)) {
            return $raw;
        }

        $base = trim((string) config('services.scraper.base_url', ''));
        if ($base === '') {
            return null;
        }

        return $this->absoluteUrl(rtrim($base, '/').'/', $raw);
    }

    private function absoluteUrl(string $base, string $href): string
    {
        $href = trim($href);
        $base = trim($base);

        if ($href === '') {
            return $base;
        }

        if (str_starts_with($href, '//')) {
            $scheme = parse_url($base, PHP_URL_SCHEME) ?: 'https';

            return $scheme.':'.$href;
        }

        if (preg_match('~^https?://~i', $href)) {
            return $href;
        }

        $parts = parse_url($base) ?: [];
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';

        if (str_starts_with($href, '/')) {
            return $scheme.'://'.$host.$href;
        }

        $path = $parts['path'] ?? '/';
        $dir = preg_replace('~/[^/]*$~', '/', $path);

        return $scheme.'://'.$host.$dir.$href;
    }

    /**
     * Crawl up to `$maxPages` listing URLs (first page + older / rel=next) and merge unique posts.
     *
     * @return array{0: list<array{source_url: string, title: string, featured_image: ?string}>, 1: int}
     */
    private function collectListingPostSummariesMultiPage(HttpBrowser $browser, string $listingUrl, int $maxPages): array
    {
        $merged = [];
        $seenKeys = [];
        $current = $listingUrl;
        $visitedListing = [];
        $pagesCrawled = 0;

        for ($i = 0; $i < $maxPages && $current !== null && $current !== ''; $i++) {
            if (isset($visitedListing[$current])) {
                break;
            }
            $visitedListing[$current] = true;

            $crawler = $browser->request('GET', $current);
            $resolved = $crawler->getUri();
            $pagesCrawled++;

            $batch = $this->extractPostSummariesFromListingHtml($crawler, $resolved);
            foreach ($batch as $row) {
                $k = $row['source_url'];
                if (! isset($seenKeys[$k])) {
                    $seenKeys[$k] = true;
                    $merged[] = $row;
                }
            }

            $next = $this->findNextListingPageUrl($crawler, $resolved);
            if ($next === null || $next === $current) {
                break;
            }
            $current = $next;
        }

        return [$merged, $pagesCrawled];
    }

    /**
     * @return list<array{source_url: string, title: string, featured_image: ?string}>
     */
    private function extractPostSummariesFromListingHtml(Crawler $crawler, string $listingUri): array
    {
        $items = [];

        $crawler->filter('article.post-outer')->each(function (Crawler $article) use (&$items, $listingUri): void {
            $titleLink = $article->filter('h3.post-title a.entry-title')->first();
            if (! $titleLink->count()) {
                $titleLink = $article->filter('a.entry-title[itemprop="name"]')->first();
            }
            if (! $titleLink->count()) {
                $titleLink = $article->filter('a.entry-title')->first();
            }

            $href = '';
            $title = '';
            if ($titleLink->count()) {
                $href = trim((string) $titleLink->attr('href'));
                $title = trim($titleLink->text());
            }

            if ($href === '') {
                $fallback = $article->filter('div.postinner > a.image[href]')->first();
                if (! $fallback->count()) {
                    $fallback = $article->filter('a.image[href]')->first();
                }
                if ($fallback->count()) {
                    $href = trim((string) $fallback->attr('href'));
                }
            }

            if ($href === '') {
                return;
            }

            $full = strtok($this->absoluteUrl($listingUri, $href), '#');
            $path = parse_url($full, PHP_URL_PATH) ?? '';
            if (! preg_match('~^/\d{4}/\d{2}/[^/]+\.html$~', $path)) {
                return;
            }

            $img = '';
            $imgNode = $article->filter('div.postinner a.image img')->first();
            if (! $imgNode->count()) {
                $imgNode = $article->filter('a.image img')->first();
            }
            if ($imgNode->count()) {
                $img = trim((string) $imgNode->attr('src'));
                if ($img === '') {
                    $img = trim((string) $imgNode->attr('data-src'));
                }
                if ($img !== '') {
                    $img = strtok($this->absoluteUrl($listingUri, $img), '#');
                }
            }

            if ($title === '') {
                $title = pathinfo($path, PATHINFO_FILENAME);
            }

            $items[] = [
                'source_url' => $full,
                'title' => $title,
                'featured_image' => $img !== '' ? $img : null,
            ];
        });

        $seen = [];
        $unique = [];
        foreach ($items as $item) {
            $key = $item['source_url'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    private function findNextListingPageUrl(Crawler $crawler, string $listingUri): ?string
    {
        $selectors = [
            'link[rel="next"]',
            'a.blog-pager-older-link',
            'a#blog-pager-older-link',
            'a#Blog1_blog-pager-older-link',
            '.blog-pager-older-link',
            'a.infinity-next-link',
        ];

        foreach ($selectors as $selector) {
            $node = $crawler->filter($selector)->first();
            if (! $node->count()) {
                continue;
            }
            $href = trim((string) $node->attr('href'));
            if ($href === '') {
                continue;
            }

            return strtok($this->absoluteUrl($listingUri, $href), '#');
        }

        return null;
    }

    /**
     * @param  array{source_url: string, title: string, featured_image: ?string}  $row
     */
    private function upsertPostFromListingRow(Category $category, array $row): Post
    {
        $postUrl = strtok($row['source_url'], '#');
        $path = trim(parse_url($postUrl, PHP_URL_PATH) ?? '', '/');
        $pathSlug = Str::slug(str_replace(['/', '.html'], ['-', ''], $path));
        if ($pathSlug === '') {
            $pathSlug = 'post-'.md5($postUrl);
        }

        $existing = Post::query()->where('slug', $pathSlug)->first();
        $post = $existing ?? new Post;

        $oldFeaturedPath = $existing?->getRawOriginal('featured_image');

        $post->category_id = $category->id;
        $post->title = $row['title'];
        $post->slug = $pathSlug;
        $post->source_url = $postUrl;
        $post->featured_image = $this->storeRemoteFeaturedImage($row['featured_image']);

        if ($existing && filled($existing->content) && strlen(strip_tags((string) $existing->content)) > 2) {
            $post->content = $existing->content;
        } else {
            $post->content = '<p></p>';
        }

        $post->save();

        $this->deleteStoredFeaturedIfReplaced($oldFeaturedPath, $post->featured_image);

        return $post;
    }

    /**
     * One request = one post (by queue or `post_id`): fetch full HTML from `source_url`, parse body + MCQs + PDF links.
     * Default `persist=0`: JSON only. `persist=1`: replace post content, featured image, files, and questions (old rows deleted first).
     * `preview=1`: do not move queue pointer and never persist.
     */
    public function scrapePostDetail(Request $request)
    {
        $preview = $request->boolean('preview');
        $persist = $request->boolean('persist', false) && ! $preview;

        $postIdParam = $request->query('post_id');

        $eligible = Post::query()
            ->whereNotNull('source_url')
            ->where('source_url', '!=', '');

        $settings = SiteSetting::query()->first();
        if (! $settings) {
            $settings = SiteSetting::query()->create([
                'site_name' => 'Arabic Blog',
                'logo_url' => null,
                'primary_color' => '#0f766e',
                'accent_color' => '#f59e0b',
                'text_color' => '#111827',
                'background_color' => '#f8fafc',
                'last_processed_category_id' => 0,
                'last_processed_post_id' => 0,
            ]);
        }

        if (filled($postIdParam)) {
            $post = (clone $eligible)->whereKey((int) $postIdParam)->first();
            if (! $post) {
                return response()->json([
                    'message' => 'Post not found or missing source_url.',
                ], 404);
            }
        } else {
            $lastProcessedId = (int) ($settings->last_processed_post_id ?? 0);
            $post = (clone $eligible)
                ->where('id', '>', $lastProcessedId)
                ->orderBy('id')
                ->first();

            if (! $post) {
                $settings->last_processed_post_id = 0;
                $settings->save();

                $post = (clone $eligible)
                    ->orderBy('id')
                    ->first();
            }
        }

        if (! $post) {
            return response()->json([
                'message' => 'No posts with source_url in database.',
            ], 422);
        }

        $sourceUrl = trim((string) $post->source_url);
        if ($sourceUrl === '') {
            return response()->json(['message' => 'Empty source_url.', 'post_id' => $post->id], 422);
        }

        $browser = new HttpBrowser(HttpClient::create([
            'timeout' => 180,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (compatible; ArabicBlogImporter/1.0)',
                'Accept-Language' => 'ar,en;q=0.9',
            ],
        ]));

        try {
            $crawler = $browser->request('GET', $sourceUrl);
            $resolved = $crawler->getUri();
            $parsed = $this->parseIkhtibaratyPostPage($crawler, $resolved, $post->slug);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Fetch failed.',
                'post_id' => $post->id,
                'scrape_url' => $sourceUrl,
                'error' => $e->getMessage(),
            ], 502);
        }

        $queueCycleReset = false;

        if ($persist) {
            $post->questions()->delete();
            $post->files()->delete();

            $oldFeaturedPath = $post->getRawOriginal('featured_image');
            $post->title = $parsed['title'];
            $post->content = $parsed['content_html'] !== '' ? $parsed['content_html'] : '<p></p>';
            $post->featured_image = $this->storeRemoteFeaturedImage($parsed['featured_image_url']);
            $post->save();
            $this->deleteStoredFeaturedIfReplaced($oldFeaturedPath, $post->featured_image);

            foreach ($parsed['file_urls'] as $url) {
                PostFile::query()->create([
                    'post_id' => $post->id,
                    'file_url' => $url,
                    'file_type' => 'pdf',
                ]);
            }

            foreach ($parsed['questions'] as $q) {
                PostQuestion::query()->create([
                    'post_id' => $post->id,
                    'question' => $q['question'],
                    'options' => $q['options'],
                    'correct_option' => (string) $q['correct_option'],
                ]);
            }
        }

        $settings->detail_scrape_last_post_id = $post->id;
        $settings->detail_scrape_last_title = $parsed['title'];
        $settings->detail_scrape_last_slug = $post->slug;
        $settings->detail_scrape_last_source_url = $sourceUrl;
        $settings->detail_scrape_last_at = now();

        if (! $preview && ! filled($postIdParam)) {
            $maxPostId = (clone $eligible)->max('id');
            if ($maxPostId !== null && (int) $post->id === (int) $maxPostId) {
                $settings->last_processed_post_id = 0;
                $queueCycleReset = true;
            } else {
                $settings->last_processed_post_id = $post->id;
            }
        }

        $settings->save();

        $questionsForJson = array_map(function (array $q): array {
            return [
                'question' => $q['question'],
                'options' => $q['options'],
                'correct_option' => $q['correct_option'],
            ];
        }, $parsed['questions']);

        return response()->json([
            'preview' => $preview,
            'persisted' => $persist,
            'post_id' => $post->id,
            'slug' => $post->slug,
            'scrape_url' => $sourceUrl,
            'resolved_url' => $resolved ?? $sourceUrl,
            'title' => $parsed['title'],
            'content_html' => $parsed['content_html'],
            'content_length' => strlen($parsed['content_html']),
            'featured_image_url' => $parsed['featured_image_url'],
            'file_urls' => $parsed['file_urls'],
            'questions' => $questionsForJson,
            'questions_count' => count($questionsForJson),
            'last_processed_post_id' => (int) ($settings->last_processed_post_id ?? 0),
            'queue_cycle_reset' => $queueCycleReset,
        ]);
    }

    /**
     * @return array{
     *     title: string,
     *     content_html: string,
     *     featured_image_url: ?string,
     *     file_urls: list<string>,
     *     questions: list<array{question: string, options: list<array{text: string}>, correct_option: int}>
     * }
     */
    private function parseIkhtibaratyPostPage(Crawler $crawler, string $_resolvedUri, ?string $titleFallback = null): array
    {
        $title = '';
        $topicTitle = $crawler->filter('.topic-title')->first();
        if ($topicTitle->count()) {
            $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode($topicTitle->text())) ?? '');
        }
        if ($title === '') {
            $h1 = $crawler->filter('h1.entry-title, h1.post-title')->first();
            if ($h1->count()) {
                $title = trim($h1->text());
            }
        }
        if ($title === '') {
            $h1 = $crawler->filter('h1')->first();
            if ($h1->count()) {
                $title = trim($h1->text());
            }
        }
        if ($title === '') {
            $titleNode = $crawler->filter('title')->first();
            if ($titleNode->count()) {
                $title = trim(preg_replace('/\s*[\-|–|—].*$/u', '', html_entity_decode($titleNode->text())));
            }
        }
        if ($title === '') {
            $title = filled($titleFallback) ? (string) $titleFallback : 'Post';
        }

        $bodyNode = $crawler->filter('.entry-content')->first();
        if (! $bodyNode->count()) {
            $bodyNode = $crawler->filter('.post-body')->first();
        }

        $content = $bodyNode->count() ? $bodyNode->html() : '';

        $featured = null;
        $og = $crawler->filter('meta[property="og:image"]')->first();
        if ($og->count()) {
            $featured = trim((string) $og->attr('content'));
        }

        return [
            'title' => $title,
            'content_html' => $content,
            'featured_image_url' => filled($featured) ? $featured : null,
            'file_urls' => $this->collectPdfLinksFromBody($bodyNode),
            'questions' => $this->extractMcqQuestionsFromBody($bodyNode),
        ];
    }

    /**
     * Collect every link/src in post HTML that points at a PDF (or typical PDF download hosts).
     *
     * @return list<string>
     */
    private function collectPdfLinksFromBody(Crawler $bodyNode): array
    {
        if (! $bodyNode->count()) {
            return [];
        }

        $seen = [];

        $remember = function (string $raw) use (&$seen): void {
            $url = trim($raw);
            if ($url === '') {
                return;
            }
            $url = strtok($url, '#') ?: $url;
            if (! $this->urlLooksLikePdfDownload($url)) {
                return;
            }
            $seen[$url] = true;
        };

        $selectors = [
            ['a[href]', 'href'],
            ['area[href]', 'href'],
            ['iframe[src]', 'src'],
            ['embed[src]', 'src'],
            ['object[data]', 'data'],
            ['object[src]', 'src'],
        ];

        foreach ($selectors as [$selector, $attr]) {
            $bodyNode->filter($selector)->each(function (Crawler $node) use ($remember, $attr): void {
                $remember((string) $node->attr($attr));
            });
        }

        return array_keys($seen);
    }

    /**
     * Heuristic: URL is likely a PDF or a Google Drive / similar file download used for PDFs on educational blogs.
     */
    private function urlLooksLikePdfDownload(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        $lower = strtolower($url);
        if (str_starts_with($lower, 'javascript:') || str_starts_with($lower, 'mailto:') || str_starts_with($lower, 'tel:')) {
            return false;
        }

        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $query = (string) (parse_url($url, PHP_URL_QUERY) ?? '');

        if (preg_match('~\.pdf(?:[\?#]|$)~i', $url) || preg_match('~/[^/]+\.pdf$~i', $path)) {
            return true;
        }

        if ($query !== '' && preg_match('~(?:^|&)(?:format|exportformat|export_format|filetype|type)=pdf(?:&|$)~i', '&'.$query.'&')) {
            return true;
        }

        if (str_contains($lower, 'drive.google.com')) {
            if (preg_match('~drive\.google\.com/file/d/~i', $url)) {
                return true;
            }
            if (preg_match('~drive\.google\.com/open\?~i', $url) && str_contains($lower, 'id=')) {
                return true;
            }
            if (preg_match('~drive\.google\.com/uc\?~i', $url)) {
                return true;
            }
            if (str_contains($lower, 'drive.usercontent.google.com') && str_contains($lower, '.pdf')) {
                return true;
            }
        }

        if (str_contains($lower, 'docs.google.com') && str_contains($lower, 'export') && str_contains($lower, 'format=pdf')) {
            return true;
        }

        if (str_contains($lower, 'dropbox.com') && (str_contains($lower, '.pdf') || str_contains($lower, 'dl=1'))) {
            return true;
        }

        if ((str_contains($lower, 'onedrive.live.com') || str_contains($lower, '1drv.ms')) && str_contains($lower, '.pdf')) {
            return true;
        }

        if (preg_match('~(?:^|/)(?:pdf|pdfs)(?:/|[._-])~i', $path)) {
            return true;
        }

        return false;
    }

    /**
     * Reading-comprehension style blocks: `.reading-quiz-box .reading-question` with `data-answer`
     * matching a radio's `value`, options under `.reading-options`.
     *
     * @return list<array{question: string, options: list<array{text: string}>, correct_option: int}>
     */
    private function extractReadingQuizQuestions(Crawler $bodyNode): array
    {
        if (! $bodyNode->count()) {
            return [];
        }

        $blocks = $bodyNode->filter('.reading-quiz-box .reading-question');
        if (! $blocks->count()) {
            $blocks = $bodyNode->filter('.reading-question');
        }
        if (! $blocks->count()) {
            return [];
        }

        $out = [];
        $blocks->each(function (Crawler $block) use (&$out): void {
            $answerKey = trim((string) $block->attr('data-answer'));

            $questionParts = [];
            $block->filter('p')->each(function (Crawler $p) use (&$questionParts): void {
                $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode($p->text())) ?? '');
                if ($t !== '') {
                    $questionParts[] = $t;
                }
            });
            $questionText = implode(' ', $questionParts);

            $options = [];
            $correctIdx = 0;
            $matched = false;

            $block->filter('.reading-options input[type="radio"]')->each(function (Crawler $radio) use (&$options, &$correctIdx, &$matched, $answerKey): void {
                $dom = $radio->getNode(0);
                if (! $dom instanceof \DOMElement) {
                    return;
                }
                if (strtolower($dom->getAttribute('type')) !== 'radio') {
                    return;
                }

                $val = trim($dom->getAttribute('value'));
                $label = $radio->ancestors()->filter('label')->first();
                $labelText = '';
                if ($label->count()) {
                    $labelText = trim(preg_replace('/\s+/u', ' ', html_entity_decode($label->text())) ?? '');
                }
                if ($labelText === '') {
                    $labelText = $val !== '' ? $val : 'Option '.(count($options) + 1);
                }

                $options[] = ['text' => $labelText];

                if ($answerKey !== '' && strcasecmp($val, $answerKey) === 0) {
                    $correctIdx = count($options) - 1;
                    $matched = true;
                }
            });

            if ($options === []) {
                return;
            }

            if (! $matched && $answerKey !== '') {
                foreach ($options as $i => $opt) {
                    if (strcasecmp(trim((string) ($opt['text'] ?? '')), $answerKey) === 0) {
                        $correctIdx = $i;
                        $matched = true;
                        break;
                    }
                }
            }

            if ($questionText === '') {
                $questionText = 'Question '.(count($out) + 1);
            }

            $out[] = [
                'question' => $questionText,
                'options' => $options,
                'correct_option' => $matched ? $correctIdx : 0,
            ];
        });

        return $out;
    }

    /**
     * @return list<array{question: string, options: list<array{text: string}>, correct_option: int}>
     */
    private function extractMcqQuestionsFromBody(Crawler $bodyNode): array
    {
        if (! $bodyNode->count()) {
            return [];
        }

        $reading = $this->extractReadingQuizQuestions($bodyNode);
        if ($reading !== []) {
            return $reading;
        }

        $radios = $bodyNode->filter('input[type="radio"]');
        if (! $radios->count()) {
            return [];
        }

        /** @var array<string, list<Crawler>> $byName */
        $byName = [];
        $radios->each(function (Crawler $radio) use (&$byName): void {
            $node = $radio->getNode(0);
            if (! $node instanceof \DOMElement) {
                return;
            }
            if (strtolower($node->getAttribute('type')) !== 'radio') {
                return;
            }
            $name = $node->getAttribute('name');
            if ($name === '') {
                return;
            }
            $byName[$name] ??= [];
            $byName[$name][] = $radio;
        });

        $out = [];
        foreach ($byName as $name => $group) {
            if (count($group) < 2) {
                continue;
            }

            $firstRadio = $group[0];
            $fieldset = $firstRadio->ancestors()->filter('fieldset')->first();

            $questionText = '';
            if ($fieldset->count()) {
                $legend = $fieldset->filter('legend')->first();
                if ($legend->count()) {
                    $questionText = trim(preg_replace('/\s+/u', ' ', $legend->text()) ?? '');
                }
                $dataQ = trim((string) $fieldset->attr('data-question'));
                if ($questionText === '' && $dataQ !== '') {
                    $questionText = $dataQ;
                }
            }

            if ($questionText === '') {
                $container = $firstRadio->ancestors()->filter('div')->reduce(function (Crawler $node, int $_i): bool {
                    $class = strtolower((string) $node->attr('class'));

                    return str_contains($class, 'quiz')
                        || str_contains($class, 'mcq')
                        || str_contains($class, 'question');
                });

                $pick = $container->first();
                if ($pick->count()) {
                    $qNode = $pick->filter('p, h3, h4, .question, [class*="question"]')->first();
                    if ($qNode->count()) {
                        $questionText = trim(preg_replace('/\s+/u', ' ', $qNode->text()) ?? '');
                    }
                }
            }

            $options = [];
            $correctIdx = 0;
            $hasChecked = false;
            foreach ($group as $idx => $radio) {
                $dom = $radio->getNode(0);
                if (! $dom instanceof \DOMElement) {
                    continue;
                }

                $labelText = '';
                $id = $dom->getAttribute('id');
                if ($id !== '' && ! str_contains($id, '"')) {
                    $label = $bodyNode->filter('label[for="'.$id.'"]')->first();
                    if ($label->count()) {
                        $labelText = trim(preg_replace('/\s+/u', ' ', $label->text()) ?? '');
                    }
                }
                if ($labelText === '') {
                    $labelParent = $radio->ancestors()->filter('label')->first();
                    if ($labelParent->count()) {
                        $labelText = trim(preg_replace('/\s+/u', ' ', $labelParent->text()) ?? '');
                    }
                }
                if ($labelText === '') {
                    $labelText = 'Option '.($idx + 1);
                }

                $options[] = ['text' => $labelText];

                if ($dom->hasAttribute('checked')) {
                    $correctIdx = count($options) - 1;
                    $hasChecked = true;
                }
            }

            if ($fieldset->count()) {
                $dc = $fieldset->attr('data-correct');
                if ($dc !== null && $dc !== '' && ctype_digit((string) $dc)) {
                    $correctIdx = min(count($options) - 1, max(0, (int) $dc));
                    $hasChecked = true;
                }
            }

            if ($questionText === '') {
                $questionText = 'سؤال: '.$name;
            }

            $out[] = [
                'question' => $questionText,
                'options' => $options,
                'correct_option' => $hasChecked ? $correctIdx : 0,
            ];
        }

        return $out;
    }

    private function upsertPostFromSourcePage(HttpBrowser $browser, Category $category, string $postUrl): Post
    {
        $postUrl = strtok($postUrl, '#');
        $path = trim(parse_url($postUrl, PHP_URL_PATH) ?? '', '/');
        $pathSlug = Str::slug(str_replace(['/', '.html'], ['-', ''], $path));
        if ($pathSlug === '') {
            $pathSlug = 'post-'.md5($postUrl);
        }

        $crawler = $browser->request('GET', $postUrl);
        $resolved = $crawler->getUri();

        $parsed = $this->parseIkhtibaratyPostPage($crawler, $resolved, $pathSlug);

        $post = Post::query()
            ->where('slug', $pathSlug)
            ->first();

        if (! $post) {
            $post = new Post;
        }

        $oldFeaturedPath = $post->exists ? $post->getRawOriginal('featured_image') : null;

        $post->category_id = $category->id;
        $post->title = $parsed['title'];
        $post->slug = $pathSlug;
        $post->source_url = strtok($resolved, '?') ?: $postUrl;
        $post->content = $parsed['content_html'] !== '' ? $parsed['content_html'] : '<p></p>';
        $post->featured_image = $this->storeRemoteFeaturedImage($parsed['featured_image_url']);
        $post->save();

        $this->deleteStoredFeaturedIfReplaced($oldFeaturedPath, $post->featured_image);

        $post->files()->delete();
        foreach ($parsed['file_urls'] as $url) {
            PostFile::query()->create([
                'post_id' => $post->id,
                'file_url' => $url,
                'file_type' => 'pdf',
            ]);
        }

        return $post;
    }

    private function storeRemoteFeaturedImage(?string $url): ?string
    {
        if (! filled($url)) {
            return null;
        }

        $url = trim($url);
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        try {
            $response = Http::timeout(45)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; ArabicBlogImporter/1.0)',
                    'Accept' => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
                ])
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();
            if (strlen($body) < 256 || strlen($body) > 5 * 1024 * 1024) {
                return null;
            }

            $ext = $this->guessImageExtension($url, $response->header('Content-Type'));
            $relativePath = 'posts/featured/'.hash('sha256', $url).'.'.$ext;

            if (Storage::disk('public')->exists($relativePath)) {
                return $relativePath;
            }

            Storage::disk('public')->put($relativePath, $body);

            return $relativePath;
        } catch (\Throwable) {
            return null;
        }
    }

    private function guessImageExtension(string $url, ?string $contentType): string
    {
        $ct = strtolower((string) $contentType);
        if (str_contains($ct, 'png')) {
            return 'png';
        }
        if (str_contains($ct, 'webp')) {
            return 'webp';
        }
        if (str_contains($ct, 'gif')) {
            return 'gif';
        }
        if (str_contains($ct, 'jpeg') || str_contains($ct, 'jpg')) {
            return 'jpg';
        }

        if (preg_match('~\.(png|jpe?g|gif|webp)(\?|$)~i', $url, $m)) {
            $e = strtolower($m[1]);

            return $e === 'jpeg' ? 'jpg' : $e;
        }

        return 'jpg';
    }

    private function deleteStoredFeaturedIfReplaced(?string $oldPath, ?string $newPath): void
    {
        if (blank($oldPath) || (string) $oldPath === (string) $newPath) {
            return;
        }

        if (preg_match('~^https?://~i', (string) $oldPath)) {
            return;
        }

        if (! Storage::disk('public')->exists($oldPath)) {
            return;
        }

        Storage::disk('public')->delete($oldPath);
    }
}
