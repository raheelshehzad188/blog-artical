<x-filament-panels::page>
    <div class="grid gap-6">
        <x-filament::section>
            <x-slot name="heading">
                Post import queue pointer
            </x-slot>
            <x-slot name="description">
                After each queued run, this advances. When every subcategory has been processed, it resets to <strong>0</strong>.
            </x-slot>

            <div class="flex flex-col gap-2 text-sm text-gray-600 dark:text-gray-400">
                <p>
                    <span class="font-medium text-gray-950 dark:text-white">last_processed_category_id:</span>
                    <code
                        class="ms-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-sm dark:bg-white/10"
                    >{{ $lastProcessedCategoryId ?? '—' }}</code>
                </p>
                <p>
                    <span class="font-medium text-gray-950 dark:text-white">last_processed_post_id:</span>
                    <code
                        class="ms-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-sm dark:bg-white/10"
                    >{{ $lastProcessedPostId ?? '—' }}</code>
                    <span class="ms-1 text-xs">(post detail / MCQ queue)</span>
                </p>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Categories import (cron)
            </x-slot>
            <x-slot name="description">
                GET endpoint — imports / refreshes menu categories from the source site. Use in server cron or call manually.
            </x-slot>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                <input
                    type="text"
                    readonly
                    value="{{ $categoriesUrl }}"
                    class="fi-input block w-full min-w-0 rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/20"
                />
                <x-filament::button
                    color="gray"
                    tag="button"
                    type="button"
                    x-data
                    x-on:click="window.navigator.clipboard.writeText(@js($categoriesUrl))"
                >
                    Copy URL
                </x-filament::button>
            </div>

            <div class="mt-4">
                <p class="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    Example (cron / terminal)
                </p>
                <pre class="overflow-x-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100 dark:bg-gray-900"><code>{{ $curlCategories }}</code></pre>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Posts import (cron) — listing
            </x-slot>
            <x-slot name="description">
                GET — processes <strong>one</strong> queued subcategory per request (pagination up to <code class="text-xs">max_pages</code>). Optional:
                <code class="text-xs">preview=1</code>,
                <code class="text-xs">limit=50</code>,
                <code class="text-xs">category_id=…</code> for a fixed subcategory.
            </x-slot>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                <input
                    type="text"
                    readonly
                    value="{{ $postsUrlQueued }}"
                    class="fi-input block w-full min-w-0 rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/20"
                />
                <x-filament::button
                    color="gray"
                    tag="button"
                    type="button"
                    x-data
                    x-on:click="window.navigator.clipboard.writeText(@js($postsUrlQueued))"
                >
                    Copy URL
                </x-filament::button>
            </div>

            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Base URL without query:
                <code class="rounded bg-gray-100 px-1 dark:bg-white/10">{{ $postsUrl }}</code>
            </p>

            <div class="mt-4">
                <p class="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    Example (cron / terminal)
                </p>
                <pre class="overflow-x-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100 dark:bg-gray-900"><code>{{ $curlPosts }}</code></pre>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Post crawl — detail + MCQs + PDFs (<code class="text-xs font-normal">/scrape-post-detail</code>)
            </x-slot>
            <x-slot name="description">
                GET — <strong>post crawl</strong>: one post per request from <code class="text-xs">source_url</code> (queued, or <code class="text-xs">post_id=…</code>). JSON response; add <code class="text-xs">persist=1</code> to save content, files, questions. <code class="text-xs">preview=1</code> = no DB, no queue move.
            </x-slot>

            <p class="mb-2 text-sm font-medium text-gray-950 dark:text-white">
                Queue — next post, advance pointer (JSON only)
            </p>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                <input
                    type="text"
                    readonly
                    value="{{ $postDetailUrl }}"
                    class="fi-input block w-full min-w-0 rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/20"
                />
                <x-filament::button
                    color="gray"
                    tag="button"
                    type="button"
                    x-data
                    x-on:click="window.navigator.clipboard.writeText(@js($postDetailUrl))"
                >
                    Copy
                </x-filament::button>
            </div>

            <p class="mb-2 mt-4 text-sm font-medium text-gray-950 dark:text-white">
                Save to database (replace content / MCQs / PDF list)
            </p>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                <input
                    type="text"
                    readonly
                    value="{{ $postDetailPersistUrl }}"
                    class="fi-input block w-full min-w-0 rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/20"
                />
                <x-filament::button
                    color="gray"
                    tag="button"
                    type="button"
                    x-data
                    x-on:click="window.navigator.clipboard.writeText(@js($postDetailPersistUrl))"
                >
                    Copy
                </x-filament::button>
            </div>

            <p class="mb-2 mt-4 text-sm font-medium text-gray-950 dark:text-white">
                Preview — test scrape, no queue / DB change
            </p>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                <input
                    type="text"
                    readonly
                    value="{{ $postDetailPreviewUrl }}"
                    class="fi-input block w-full min-w-0 rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/20"
                />
                <x-filament::button
                    color="gray"
                    tag="button"
                    type="button"
                    x-data
                    x-on:click="window.navigator.clipboard.writeText(@js($postDetailPreviewUrl))"
                >
                    Copy
                </x-filament::button>
            </div>

            <div class="mt-4 space-y-3">
                <div>
                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        curl — queue (cron)
                    </p>
                    <pre class="overflow-x-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100 dark:bg-gray-900"><code>{{ $curlPostDetailQueue }}</code></pre>
                </div>
                <div>
                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        curl — persist (save DB)
                    </p>
                    <pre class="overflow-x-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100 dark:bg-gray-900"><code>{{ $curlPostDetailPersist }}</code></pre>
                </div>
                <div>
                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        curl — preview only
                    </p>
                    <pre class="overflow-x-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100 dark:bg-gray-900"><code>{{ $curlPostDetail }}</code></pre>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
