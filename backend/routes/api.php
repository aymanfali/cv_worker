<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\CommentApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\PostMediaApiController;
use App\Http\Controllers\Api\V1\ProfileApiController;
use App\Http\Controllers\Api\V1\ReactionApiController;
use App\Http\Middleware\ApiSetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
*/

$registerApiRoutes = function () {
    // Auth Routes
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/login', [AuthApiController::class, 'login'])->name('login');
        Route::post('/social/exchange', [AuthApiController::class, 'exchangeSocialCode'])->name('social.exchange');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthApiController::class, 'me'])->name('me');
            Route::post('/logout', [AuthApiController::class, 'logout'])->name('logout');
            Route::post('/profile', [ProfileApiController::class, 'update'])->name('profile.update');
        });
    });

    // Category Routes
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [CategoryApiController::class, 'index'])->name('index');
        Route::get('/{category}', [CategoryApiController::class, 'show'])->name('show');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/', [CategoryApiController::class, 'store'])->name('store');
            Route::put('/{category}', [CategoryApiController::class, 'update'])->name('update');
            Route::delete('/{category}', [CategoryApiController::class, 'destroy'])->name('destroy');
        });
    });

    // Post Routes
    Route::prefix('posts')->name('posts.')->group(function () {
        Route::get('/', [PostApiController::class, 'index'])->name('index');
        Route::get('/{post}', [PostApiController::class, 'show'])->name('show');
        Route::get('/{post}/comments', [CommentApiController::class, 'index'])->name('comments.index');
        Route::get('/{post}/reactions', [ReactionApiController::class, 'show'])->name('reactions.show');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [PostApiController::class, 'mine'])->name('mine');
            Route::post('/', [PostApiController::class, 'store'])->name('store');
            Route::put('/{post}', [PostApiController::class, 'update'])->name('update');
            Route::delete('/{post}', [PostApiController::class, 'destroy'])->name('destroy');
            Route::post('/{post}/comments', [CommentApiController::class, 'store'])->name('comments.store');
            Route::put('/{post}/reactions', [ReactionApiController::class, 'update'])->name('reactions.update');
        });
    });

    Route::middleware('auth:sanctum')->prefix('media')->name('media.')->group(function () {
        Route::post('/images', [PostMediaApiController::class, 'image'])->name('images');
        Route::post('/videos/validate', [PostMediaApiController::class, 'video'])->name('videos.validate');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::put('/comments/{comment}', [CommentApiController::class, 'update'])->name('comments.update');
        Route::delete('/comments/{comment}', [CommentApiController::class, 'destroy'])->name('comments.destroy');
    });
};

// Localized URL prefix routes: e.g. /api/v1/en/posts or /api/v1/ar/posts
Route::prefix('{locale}')
    ->where(['locale' => 'en|ar'])
    ->middleware([ApiSetLocale::class])
    ->name('api.localized.')
    ->group($registerApiRoutes);

// Unlocalized URL prefix routes: e.g. /api/v1/posts (determines locale from Accept-Language header or ?locale=ar)
Route::middleware([ApiSetLocale::class])
    ->name('api.')
    ->group($registerApiRoutes);
