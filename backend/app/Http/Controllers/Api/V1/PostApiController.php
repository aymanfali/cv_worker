<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostApiController extends Controller
{
    public function __construct(
        protected PostService $postService
    ) {}

    public function mine(Request $request): JsonResponse
    {
        $query = Post::query()->where('user_id', $request->user()->id)->with(['author', 'category.translations', 'translations'])->withCount('reactions');
        dd($query);
        if ($search = $request->query('search')) $query->whereHas('translations', fn($q) => $q->where('title', 'like', "%{$search}%"));
        if ($status = $request->query('status')) $query->where('status', $status);
        return ApiResponse::resource(PostResource::collection($query->latest('created_at')->paginate(min((int) $request->query('per_page', 15), 100))), 'Your posts retrieved successfully.');
    }

    /**
     * Display a listing of posts.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Post::query()
            ->with(['author', 'category.translations', 'translations'])
            ->withCount('reactions');

        // Search by title or excerpt
        if ($search = $request->query('search')) {
            $query->whereHas('translations', function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // Featured filter
        if ($request->has('is_featured')) {
            $query->where('is_featured', filter_var($request->query('is_featured'), FILTER_VALIDATE_BOOLEAN));
        }

        // Status filter (for public API, default to published only unless authenticated admin requests status)
        if ($request->has('status') && $request->user()) {
            $query->where('status', $request->query('status'));
        } elseif (! $request->user()) {
            $query->where('status', PostStatus::PUBLISHED)
                ->where(function ($q) {
                    $q->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                });
        }

        $perPage = min((int) $request->query('per_page', 15), 100);
        $posts = $query->latest('published_at')->latest('created_at')->paginate($perPage);

        return ApiResponse::resource(PostResource::collection($posts), 'Posts retrieved successfully.');
    }

    /**
     * Display the specified post.
     */
    public function show(string $idOrSlug): JsonResponse
    {
        $post = Post::query()
            ->with(['author', 'category.translations', 'translations'])
            ->withCount('reactions')
            ->where('id', $idOrSlug)
            ->orWhereHas('translations', function ($q) use ($idOrSlug) {
                $q->where('slug', $idOrSlug);
            })
            ->firstOrFail();

        return ApiResponse::resource(new PostResource($post), 'Post retrieved successfully.');
    }

    /**
     * Store a newly created post.
     */
    public function store(PostRequest $request): JsonResponse
    {
        Gate::authorize('create', Post::class);
        $post = $this->postService->create(
            $request->validated(),
            $request->user()->id
        );

        return ApiResponse::resource(new PostResource($post), 'Post created successfully.', 201);
    }

    /**
     * Update the specified post.
     */
    public function update(PostRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('update', $post);
        $updatedPost = $this->postService->update(
            $post,
            $request->validated()
        );

        return ApiResponse::resource(new PostResource($updatedPost), 'Post updated successfully.');
    }

    /**
     * Remove the specified post.
     */
    public function destroy(Post $post): JsonResponse
    {
        Gate::authorize('delete', $post);
        $this->postService->delete($post);

        return ApiResponse::noContent();
    }
}
