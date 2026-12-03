<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use App\Services\QueryBuilder\QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Display a listing of categories.
     */
    public function index(): Response
    {
        $locale = app()->getLocale();

        $supportedLocales = config('app.supported_locales', ['en', 'ar']);

        $config = [
            'select' => [
                'categories.id',
                'categories.image',
                'categories.slug',
                'categories.is_active',
                'categories.parent_id',
                'categories.created_at',
                'categories.updated_at',
                'categories.deleted_at',
            ],

            'with' => [
                'parent',
                'translations',
            ],

            'search' => [
                [
                    'relation' => 'translations',
                    'column' => 'name',
                    'operator' => 'like',
                ],
                'slug',
            ],

            'filters' => [
                'name' => [
                    'relation' => 'translations',
                    'column' => 'name',
                    'operator' => 'like',
                ],

                'parent_id' => 'equals',

                'is_active' => 'boolean',

                'created_at' => [
                    'from' => 'created_from',
                    'to' => 'created_to',
                ],

                'updated_at' => [
                    'from' => 'updated_from',
                    'to' => 'updated_to',
                ],

                'deleted_at' => [
                    'from' => 'deleted_from',
                    'to' => 'deleted_to',
                ],
            ],

            'sort' => [
                'slug',
                'is_active',
                'created_at',
                'updated_at',
            ],

            'default_sort' => 'created_at',
        ];

        $query = Category::query()
            ->with([
                'parent.translations',
                'translations',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Soft deletes
        |--------------------------------------------------------------------------
        */

        if (request()->boolean('only_trashed')) {
            $query->onlyTrashed();
        } elseif (request()->boolean('with_trashed')) {
            $query->withTrashed();
        }

        /*
        |--------------------------------------------------------------------------
        | Query Builder
        |--------------------------------------------------------------------------
        */

        $builder = QueryBuilder::for($query)
            ->withConfig($config);

        $perPage = request()->integer('per_page', 10);

        $categories = request()->boolean('paginate', true)
            ? $builder->paginate($perPage)
            : $builder->apply()->get();

        /*
        |--------------------------------------------------------------------------
        | Parent categories — load ALL translations so dialogs can show names
        |--------------------------------------------------------------------------
        */

        $parentCategories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['translations'])
            ->orderBy('slug')
            ->get([
                'id',
                'slug',
            ]);

        return Inertia::render('categories/Index', [
            'categories' => $categories,

            'parentCategories' => $parentCategories,

            'locale' => $locale,

            'supportedLocales' => $supportedLocales,

            'filters' => request()->all([
                'search',
                'name',
                'parent_id',
                'is_active',

                'created_from',
                'created_to',

                'updated_from',
                'updated_to',

                'deleted_from',
                'deleted_to',

                'only_trashed',
                'with_trashed',
            ]),

            'sort' => request()->only([
                'sort_key',
                'sort_direction',
            ]),

            'trashed' => [
                'with_trashed' => request()->boolean('with_trashed'),
                'only_trashed' => request()->boolean('only_trashed'),
            ],
        ]);
    }

    /**
     * Display the specified category.
     */
    public function show(Category $category): Response
    {
        $locale = app()->getLocale();

        $category->load([
            'translations',
            'parent.translations',
            'children.translations',
        ]);

        return Inertia::render('categories/Show', [
            'category' => $category,
            'locale' => $locale,
        ]);
    }

    /**
     * Show the form for creating a category.
     */
    public function create(): Response
    {
        $locale = app()->getLocale();

        $supportedLocales = config('app.supported_locales', ['en', 'ar']);

        $parentCategories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['translations'])
            ->orderBy('slug')
            ->get([
                'id',
                'slug',
            ]);

        return Inertia::render('categories/Create', [
            'parentCategories' => $parentCategories,
            'locale' => $locale,
            'supportedLocales' => $supportedLocales,
        ]);
    }

    /**
     * Store a newly created category.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->categoryService->create(
            $request->validated(),
            $request->user()?->id
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.category_created'),
        ]);

        return to_route('dash.categories.index');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(Category $category): Response
    {
        $locale = app()->getLocale();

        $supportedLocales = config('app.supported_locales', ['en', 'ar']);

        $category->load([
            'translations',
            'parent.translations',
            'children.translations',
        ]);

        $parentCategories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->where('id', '!=', $category->id)
            ->with(['translations'])
            ->orderBy('slug')
            ->get([
                'id',
                'slug',
            ]);

        return Inertia::render('categories/Edit', [
            'category' => $category,
            'parentCategories' => $parentCategories,
            'locale' => $locale,
            'supportedLocales' => $supportedLocales,
        ]);
    }

    /**
     * Update the specified category.
     */
    public function update(
        CategoryRequest $request,
        Category $category
    ): RedirectResponse {
        $this->categoryService->update(
            $category,
            $request->validated()
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.category_updated'),
        ]);

        return to_route('dash.categories.index');
    }

    /**
     * Remove the specified category.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if (request()->boolean('force')) {
            $this->categoryService->forceDelete($category);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('frontend.messages.category_permanently_deleted'),
            ]);

            return back();
        }

        $this->categoryService->delete($category);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.category_deleted'),
        ]);

        return back();
    }

    /**
     * Restore the specified category.
     */
    public function restore(Category $category): RedirectResponse
    {
        $this->categoryService->restore($category);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.category_restored'),
        ]);

        return back();
    }
}
