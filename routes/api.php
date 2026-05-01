<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/home', HomeController::class);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}/posts', [PostController::class, 'byCategory']);

Route::get('/posts/by-id/{id}', [PostController::class, 'showById'])->whereNumber('id');
Route::get('/posts/{post}/questions', [PostController::class, 'questions'])->whereNumber('post');

Route::get('/posts/{slug}', [PostController::class, 'show']);
