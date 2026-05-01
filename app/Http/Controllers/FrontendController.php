<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FrontendController extends Controller
{
    public function adminLoginFallback(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, (bool) $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended('/admin');
        }

        return back()->withErrors([
            'email' => 'Invalid credentials.',
        ])->onlyInput('email');
    }

    public function index()
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->with('subcategories')
            ->orderBy('name')
            ->get();

        $latestPosts = Post::query()
            ->with('category')
            ->latest()
            ->take(8)
            ->get();

        return view('frontend.home', compact('categories', 'latestPosts'));
    }

    public function category(string $slug)
    {
        $category = Category::query()
            ->with([
                'subcategories',
                'posts' => fn ($query) => $query->latest()->with('category'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('frontend.category', compact('category'));
    }

    public function post(string $slug)
    {
        $post = Post::query()
            ->with(['category', 'files', 'questions'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('frontend.post', compact('post'));
    }
}
