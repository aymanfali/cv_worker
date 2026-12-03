<?php

namespace App\Http\Requests;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Post|null $post */
        $post = $this->route('post');

        $supportedLocales = config(
            'app.supported_locales',
            ['en', 'ar']
        );

        return [
            /*
            |--------------------------------------------------------------------------
            | Translations
            |--------------------------------------------------------------------------
            */

            'translations' => [
                'required',
                'array',
            ],

            'translations.*' => [
                'array',
            ],

            'translations.*.title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'translations.*.slug' => [
                'nullable',
                'string',
                'max:255',
            ],

            'translations.*.excerpt' => [
                'nullable',
                'string',
            ],

            'translations.*.content' => [
                'nullable',
                'string',
                'max:500000',
            ],

            /*
            |--------------------------------------------------------------------------
            | SEO
            |--------------------------------------------------------------------------
            */

            'translations.*.meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'translations.*.meta_description' => [
                'nullable',
                'string',
                'max:500',
            ],

            /*
            |--------------------------------------------------------------------------
            | Post
            |--------------------------------------------------------------------------
            */

            'category_id' => [
                'nullable',

                Rule::exists('categories', 'id')
                    ->where(function ($query) {
                        $query->whereNull('deleted_at');
                    }),
            ],

            'featured_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'remove_featured_image' => [
                'sometimes',
                'boolean',
            ],

            'status' => [
                'required',
                Rule::enum(PostStatus::class),
            ],

            'published_at' => [
                'nullable',
                'date',
            ],

            'is_featured' => [
                'sometimes',
                'boolean',
            ],

            'allow_comments' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),

            'allow_comments' => $this->boolean(
                'allow_comments',
                true
            ),

            'remove_featured_image' => $this->boolean(
                'remove_featured_image'
            ),
        ]);
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'translations.required' => __(
                'At least one translation is required.'
            ),
        ];
    }

    /**
     * Add extra validation after the main rules pass.
     */
    public function withValidator(
        Validator $validator
    ): void {
        $validator->after(function ($validator) {
            $translations = $this->input(
                'translations',
                []
            );

            /*
            |--------------------------------------------------------------------------
            | At least one complete translation
            |--------------------------------------------------------------------------
            */

            $hasAnyCompleteTranslation = collect($translations)
                ->contains(function ($translation) {
                    return ! empty($translation['title'])
                        && ! empty($translation['content']);
                });

            if (! $hasAnyCompleteTranslation) {
                $validator->errors()->add(
                    'translations',
                    __(
                        'At least one locale must have a title and content.'
                    )
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Validate provided translations
            |--------------------------------------------------------------------------
            */

            foreach ($translations as $locale => $translation) {
                $hasTitle = ! empty($translation['title']);
                $hasContent = ! empty($translation['content']);

                /*
                |--------------------------------------------------------------------------
                | Title without content
                |--------------------------------------------------------------------------
                */

                if ($hasTitle && ! $hasContent) {
                    $validator->errors()->add(
                        "translations.{$locale}.content",
                        __(
                            'Content is required when a title is provided.'
                        )
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Content without title
                |--------------------------------------------------------------------------
                */

                if ($hasContent && ! $hasTitle) {
                    $validator->errors()->add(
                        "translations.{$locale}.title",
                        __(
                            'Title is required when content is provided.'
                        )
                    );
                }
            }
        });
    }
}
