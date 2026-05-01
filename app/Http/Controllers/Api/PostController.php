<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Support\ApiPostSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * Legacy: post by slug (includes questions).
     */
    public function show(string $slug): JsonResponse
    {
        $post = Post::query()
            ->with(['category', 'files', 'questions'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json($post);
    }

    /**
     * Posts for a category (by category id). ?per_page=20 (max 50)
     */
    public function byCategory(Request $request, Category $category): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $paginator = Post::query()
            ->where('category_id', $category->id)
            ->orderByDesc('updated_at')
            ->paginate($perPage);

        $paginator->getCollection()->transform(
            fn (Post $p) => ApiPostSerializer::summary($p)
        );

        return response()->json([
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'parent_id' => $category->parent_id,
            ],
            'posts' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Post detail by numeric id (no questions; use /posts/{id}/questions).
     */
    public function showById(int $id): JsonResponse
    {
        $post = Post::query()
            ->with(['category', 'files'])
            ->whereKey($id)
            ->firstOrFail();

        return response()->json(ApiPostSerializer::detail($post));
    }

    /**
     * MCQs for a post.
     */
    public function questions(Post $post): JsonResponse
    {
        $rows = $post->questions()
            ->orderBy('id')
            ->get(['id', 'post_id', 'question', 'options', 'correct_option', 'created_at', 'updated_at']);

        return response()->json([
            'post_id' => $post->id,
            'questions' => $rows,
        ]);
    }
}
