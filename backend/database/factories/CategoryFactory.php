<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CategoryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(
            $this->faker->numberBetween(1, 3),
            true
        );

        return [
            'slug' => str($name)->slug(),
            'image' => null,
            'is_active' => $this->faker->boolean(80),
            'parent_id' => null,
        ];
    }

    public function create($attributes = [], ?Model $parent = null)
    {
        $translationData = [];
        if (is_array($attributes)) {
            if (isset($attributes['name'])) {
                $translationData['name'] = $attributes['name'];
                unset($attributes['name']);
            }
            if (isset($attributes['description'])) {
                $translationData['description'] = $attributes['description'];
                unset($attributes['description']);
            }
        }

        $category = parent::create($attributes, $parent);

        if (! empty($translationData)) {
            $category->translations()->updateOrCreate(
                ['locale' => 'en'],
                $translationData
            );
        }

        return $category;
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Category $category) {
            if ($category->translations()->count() === 0) {
                $name = $this->faker->words(2, true);
                CategoryTranslation::create([
                    'category_id' => $category->id,
                    'locale' => 'en',
                    'name' => ucfirst($name),
                    'description' => $this->faker->sentence(),
                ]);
            }
        });
    }

    public function inactive(): static
    {
        return $this->state([
            'is_active' => false,
        ]);
    }

    public function active(): static
    {
        return $this->state([
            'is_active' => true,
        ]);
    }

    public function child(Category $parent): static
    {
        return $this->state([
            'parent_id' => $parent->getKey(),
        ]);
    }
}
