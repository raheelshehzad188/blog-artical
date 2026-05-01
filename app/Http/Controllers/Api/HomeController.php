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
     * Subcategories of a top-level category + 5 most recent posts under that branch.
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

        $main = Category::query()
            ->whereNull('parent_id')
            ->whereKey($mainId)
            ->firstOrFail();

        $subcategories = Category::query()
            ->where('parent_id', $main->id)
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

        $branchCategoryIds = Category::query()
            ->where('parent_id', $main->id)
            ->pluck('id')
            ->push((int) $main->id)
            ->unique()
            ->values();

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
                'id' => $main->id,
                'name' => $main->name,
                'slug' => $main->slug,
                'description' => $main->description,
            ],
            'subcategories' => $subcategories,
            'recent_posts' => $recentPosts,
        ]);
    }
}
