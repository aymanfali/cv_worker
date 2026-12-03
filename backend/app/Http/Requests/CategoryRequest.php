<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        $supportedLocales = config('app.supported_locales', ['en', 'ar']);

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

            'translations.*.name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'translations.*.description' => [
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Category
            |--------------------------------------------------------------------------
            */

            'slug' => [
                'nullable',
                'string',
                'max:255',

                Rule::unique('categories', 'slug')
                    ->ignore($category?->id),
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'remove_image' => [
                'sometimes',
                'boolean',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'parent_id' => [
                'nullable',

                Rule::exists('categories', 'id')
                    ->where(function ($query) {
                        $query->whereNull('deleted_at');
                    }),

                Rule::notIn(
                    $category
                        ? [$category->id]
                        : []
                ),
            ],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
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
            'translations.required' => __('At least one translation is required.'),
        ];
    }

    /**
     * Add extra validation after the main rules pass.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $translations = $this->input('translations', []);

            $hasAnyName = collect($translations)
                ->contains(fn ($t) => ! empty($t['name']));

            if (! $hasAnyName) {
                $validator->errors()->add(
                    'translations',
                    __('At least one locale must have a name.')
                );
            }
        });
    }
}
