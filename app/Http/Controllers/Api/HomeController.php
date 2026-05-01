<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Support\ApiPostSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Home feed for any category (top-level or subcategory).
     *
     * - subcategories: direct children of the given category
     * - recent_posts: last 5 posts in this category + all nested descendants
     *
     * Query: main_category_id (optional if HOME_MAIN_CATEGORY_ID / config is set)
     */
    public function __invoke(Request $request): JsonResponse
    {
        $mainId = $request->query('main_category_id');
        if ($mainId === null || $mainId === '') {
            $mainId = config('blog.home_main_category_id');
        }
        $mainId = (int) $mainId;
        if ($mainId < 1) {
            return response()->json([
                'message' => 'Provide main_category_id or set HOME_MAIN_CATEGORY_ID in .env.',
            ], 422);
        }

        $anchor = Category::query()->whereKey($mainId)->first();
        if (! $anchor) {
            return response()->json([
                'message' => 'Category not found.',
                'main_category_id' => $mainId,
            ], 404);
        }

        $subcategories = Category::query()
            ->where('parent_id', $anchor->id)
            ->withCount('posts')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
                'posts_count' => $c->posts_count,
            ])
            ->values()
            ->all();

        $branchCategoryIds = $this->collectBranchCategoryIds((int) $anchor->id);

        $recentPosts = Post::query()
            ->whereIn('category_id', $branchCategoryIds)
            ->with(['category:id,name,slug,parent_id'])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Post $p) => ApiPostSerializer::summaryWithCategory($p))
            ->values()
            ->all();

        return response()->json([
            'main_category' => [
                'id' => $anchor->id,
                'name' => $anchor->name,
                'slug' => $anchor->slug,
                'description' => $anchor->description,
                'parent_id' => $anchor->parent_id,
            ],
            'subcategories' => $subcategories,
            'recent_posts' => $recentPosts,
        ]);
    }

    /**
     * Category id plus every descendant id (BFS).
     *
     * @return list<int>
     */
    private function collectBranchCategoryIds(int $rootId): array
    {
        $ids = [$rootId];
        $queue = [$rootId];

        while ($queue !== []) {
            $id = (int) array_shift($queue);
            $childIds = Category::query()
                ->where('parent_id', $id)
                ->pluck('id')
                ->all();

            foreach ($childIds as $childId) {
                $childId = (int) $childId;
                if (! in_array($childId, $ids, true)) {
                    $ids[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
