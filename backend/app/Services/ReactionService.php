<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostReaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReactionService
{
    public function set(Post $post, User $user, ?string $type): array
    {
        DB::transaction(function () use ($post, $user, $type) {
            if ($type === null) {
                $post->reactions()->where('user_id', $user->id)->delete();
            } else {
                $post->reactions()->updateOrCreate(['user_id' => $user->id], ['type' => $type]);
            }
        });

        return $this->summary($post->refresh(), $user);
    }

    public function summary(Post $post, ?User $user = null): array
    {
        $counts = $post->reactions()->selectRaw('type, count(*) as aggregate')->groupBy('type')->pluck('aggregate', 'type');

        return [
            'counts' => collect(PostReaction::TYPES)->mapWithKeys(fn ($type) => [$type => (int) ($counts[$type] ?? 0)])->all(),
            'total' => (int) $counts->sum(),
            'current' => $user ? $post->reactions()->where('user_id', $user->id)->value('type') : null,
        ];
    }
}
