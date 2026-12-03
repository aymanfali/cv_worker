<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $postId = $this->route('post')?->id ?? $this->route('comment')?->post_id;

        return ['body' => ['required', 'string', 'max:5000'], 'parent_id' => ['nullable', 'uuid', Rule::exists('comments', 'id')->where('post_id', $postId)->whereNull('parent_id')]];
    }
}
