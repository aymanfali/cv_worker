<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryApiController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Display a listing of categories.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Category::query()
            ->with(['translations', 'parent.translations']);

        // Search by name or slug
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('translations', function ($tq) use ($search) {
                    $tq->where('name', 'like', "%{$search}%");
                })->orWhere('slug', 'like', "%{$search}%");
            });
        }

        // Active status filter
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        } else {
            // Default to active categories for public API if user is unauthenticated
            if (! $request->user()) {
                $query->where('is_active', true);
            }
        }

        // Parent filter
        if ($request->has('parent_id')) {
            $parentId = $request->query('parent_id');
            if ($parentId === 'null' || $parentId === '') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
        }

        $perPage = min((int) $request->query('per_page', 15), 100);
        $categories = $query->latest()->paginate($perPage);

        return ApiResponse::resource(CategoryResource::collection($categories), 'Categories retrieved successfully.');
    }

    /**
     * Display the specified category.
     */
    public function show(string $idOrSlug): JsonResponse
    {
        $category = Category::query()
            ->with(['translations', 'parent.translations', 'children.translations'])
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();

        return ApiResponse::resource(new CategoryResource($category), 'Category retrieved successfully.');
    }

    /**
     * Store a newly created category.
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create(
            $request->validated(),
            $request->user()?->id
        );

        return ApiResponse::resource(new CategoryResource($category), 'Category created successfully.', 201);
    }

    /**
     * Update the specified category.
     */
    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $updatedCategory = $this->categoryService->update(
            $category,
            $request->validated()
        );

        return ApiResponse::resource(new CategoryResource($updatedCategory), 'Category updated successfully.');
    }

    /**
     * Remove the specified category.
     */
    public function destroy(Category $category): JsonResponse
    {
        $this->categoryService->delete($category);

        return ApiResponse::noContent();
    }
}
