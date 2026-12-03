<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\RichContentService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostMediaApiController extends Controller
{
    public function image(Request $request): JsonResponse
    {
        abort_unless($request->user()->canAccessDashboard(), 403);
        $data = $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $path = $data['image']->store('post-content', 'public');

        return ApiResponse::success(['url' => Storage::disk('public')->url($path)], 'Image uploaded successfully.', 201);
    }

    public function video(Request $request, RichContentService $content): JsonResponse
    {
        abort_unless($request->user()->canAccessDashboard(), 403);
        $data = $request->validate(['url' => ['required', 'url', 'max:2048']]);

        return ApiResponse::success(['embed_url' => $content->embedUrl($data['url'])], 'Video URL validated successfully.');
    }
}
