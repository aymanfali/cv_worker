<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostReaction;
use App\Services\ReactionService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReactionApiController extends Controller
{
    public function show(Request $request, Post $post, ReactionService $service): JsonResponse
    {
        return ApiResponse::success($service->summary($post, $request->user()), 'Reactions retrieved successfully.');
    }

    public function update(Request $request, Post $post, ReactionService $service): JsonResponse
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(PostReaction::TYPES)]]);

        return ApiResponse::success($service->set($post, $request->user(), $data['type'] ?? null), 'Reaction updated successfully.');
    }
}
