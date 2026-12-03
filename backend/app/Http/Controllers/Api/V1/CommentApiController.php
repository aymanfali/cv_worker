<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use App\Services\CommentService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CommentApiController extends Controller
{
    public function __construct(private readonly CommentService $comments) {}

    public function index(Post $post): JsonResponse
    {
        return ApiResponse::resource(CommentResource::collection($this->comments->paginate($post)), 'Comments retrieved successfully.');
    }

    public function store(CommentRequest $request, Post $post): JsonResponse
    {
        abort_unless($post->allow_comments, 409, 'Comments are closed.');

        return ApiResponse::resource(new CommentResource($this->comments->create($post, $request->user(), $request->validated())), 'Comment created successfully.', 201);
    }

    public function update(CommentRequest $request, Comment $comment): JsonResponse
    {
        Gate::authorize('update', $comment);

        return ApiResponse::resource(new CommentResource($this->comments->update($comment, $request->validated('body'))), 'Comment updated successfully.');
    }

    public function destroy(Comment $comment): JsonResponse
    {
        Gate::authorize('delete', $comment);
        $this->comments->delete($comment);

        return ApiResponse::noContent();
    }
}
