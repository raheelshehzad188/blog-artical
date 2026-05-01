<?php

use App\Http\Controllers\FrontendController;
use App\Http\Controllers\ScrapeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/category/{slug}', [FrontendController::class, 'category'])->name('category.show');
Route::get('/post/{slug}', [FrontendController::class, 'post'])->name('post.show');
Route::post('/admin/login', [FrontendController::class, 'adminLoginFallback'])->middleware('guest');
Route::get('/scrape-demo', [ScrapeController::class, 'scrapeDemo'])->name('scrape.demo');
Route::get('/scrape-import-categories', [ScrapeController::class, 'importMenuCategories'])->name('scrape.import.categories');
Route::get('/scrape-import-posts', [ScrapeController::class, 'importPosts'])->name('scrape.import.posts');
Route::get('/scrape-post-detail', [ScrapeController::class, 'scrapePostDetail'])->name('scrape.post.detail');
