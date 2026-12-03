<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CommentService
{
    public function paginate(Post $post): LengthAwarePaginator
    {
        return $post->comments()->whereNull('parent_id')->with(['user', 'replies.user'])->oldest()->paginate(20);
    }

    public function create(Post $post, User $user, array $data): Comment
    {
        return DB::transaction(function () use ($post, $user, $data) {
            $comment = $post->comments()->create([...$data, 'user_id' => $user->id]);
            $post->increment('comments_count');

            return $comment->load('user');
        });
    }

    public function update(Comment $comment, string $body): Comment
    {
        $comment->update(['body' => $body]);

        return $comment->load('user');
    }

    public function delete(Comment $comment): void
    {
        DB::transaction(function () use ($comment) {
            $count = 1 + $comment->replies()->count();
            $post = $comment->post;
            $comment->delete();
            $post->decrement('comments_count', min($count, $post->comments_count));
        });
    }
}
