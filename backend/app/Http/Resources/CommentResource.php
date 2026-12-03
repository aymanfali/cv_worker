<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'post_id' => $this->post_id, 'parent_id' => $this->parent_id, 'body' => $this->body, 'can_edit' => $request->user()?->can('update', $this->resource) ?? false, 'can_delete' => $request->user()?->can('delete', $this->resource) ?? false, 'author' => new UserResource($this->whenLoaded('user')), 'replies' => CommentResource::collection($this->whenLoaded('replies')), 'created_at' => $this->created_at?->toISOString(), 'updated_at' => $this->updated_at?->toISOString()];
    }
}
