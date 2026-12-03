<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Services\PostService;
use App\Services\QueryBuilder\QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function __construct(
        protected PostService $postService
    ) {}

    /**
     * Display a listing of posts.
     */
    public function index(): Response
    {
        $locale = app()->getLocale();

        $supportedLocales = config(
            'app.supported_locales',
            ['en', 'ar']
        );

        $config = [
            'select' => [
                'posts.id',
                'posts.user_id',
                'posts.category_id',
                'posts.featured_image',
                'posts.status',
                'posts.is_featured',
                'posts.allow_comments',
                'posts.published_at',
                'posts.views_count',
                'posts.likes_count',
                'posts.dislikes_count',
                'posts.comments_count',
                'posts.created_at',
                'posts.updated_at',
                'posts.deleted_at',
            ],

            'with' => [
                'author',
                'category',
                'translations',
            ],

            'search' => [
                [
                    'relation' => 'translations',
                    'column' => 'title',
                    'operator' => 'like',
                ],
                [
                    'relation' => 'translations',
                    'column' => 'excerpt',
                    'operator' => 'like',
                ],
            ],

            'filters' => [
                'title' => [
                    'relation' => 'translations',
                    'column' => 'title',
                    'operator' => 'like',
                ],

                'category_id' => 'equals',

                'user_id' => 'equals',

                'status' => 'equals',

                'is_featured' => 'boolean',

                'allow_comments' => 'boolean',

                'published_at' => [
                    'from' => 'published_from',
                    'to' => 'published_to',
                ],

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
                'status',
                'is_featured',
                'published_at',
                'views_count',
                'likes_count',
                'dislikes_count',
                'comments_count',
                'created_at',
                'updated_at',
            ],

            'default_sort' => 'created_at',
        ];

        $query = Post::query()
            ->with([
                'author',
                'category.translations',
                'translations',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Soft Deletes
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

        $posts = request()->boolean('paginate', true)
            ? $builder->paginate($perPage)
            : $builder->apply()->get();

        /*
        |--------------------------------------------------------------------------
        | Categories
        |--------------------------------------------------------------------------
        */

        $categories = Category::query()
            ->where('is_active', true)
            ->with('translations')
            ->orderBy('slug')
            ->get([
                'id',
                'parent_id',
                'slug',
            ]);

        return Inertia::render('posts/Index', [
            'posts' => $posts,

            'categories' => $categories,

            'locale' => $locale,

            'supportedLocales' => $supportedLocales,

            'filters' => request()->all([
                'search',
                'title',
                'category_id',
                'user_id',
                'status',
                'is_featured',
                'allow_comments',

                'published_from',
                'published_to',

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
                'with_trashed' => request()->boolean(
                    'with_trashed'
                ),

                'only_trashed' => request()->boolean(
                    'only_trashed'
                ),
            ],
        ]);
    }

    /**
     * Display the specified post.
     */
    public function show(Post $post): Response
    {
        $locale = app()->getLocale();

        $post->load([
            'translations',
            'author',
            'category.translations',
        ]);

        return Inertia::render('posts/Show', [
            'post' => $post,
            'locale' => $locale,
        ]);
    }

    /**
     * Show the form for creating a post.
     */
    public function create(): Response
    {
        Gate::authorize('create', Post::class);

        $locale = app()->getLocale();

        $supportedLocales = config(
            'app.supported_locales',
            ['en', 'ar']
        );

        $categories = Category::query()
            ->where('is_active', true)
            ->with('translations')
            ->orderBy('slug')
            ->get([
                'id',
                'parent_id',
                'slug',
            ]);

        return Inertia::render('posts/Create', [
            'categories' => $categories,
            'locale' => $locale,
            'supportedLocales' => $supportedLocales,
        ]);
    }

    /**
     * Store a newly created post.
     */
    public function store(
        PostRequest $request
    ): RedirectResponse {
        Gate::authorize('create', Post::class);

        $this->postService->create(
            $request->validated(),
            $request->user()->id
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.post_created'),
        ]);

        return to_route('dash.posts.index');
    }

    /**
     * Show the form for editing the specified post.
     */
    public function edit(Post $post): Response
    {
        Gate::authorize('update', $post);

        $locale = app()->getLocale();

        $supportedLocales = config(
            'app.supported_locales',
            ['en', 'ar']
        );

        $post->load([
            'translations',
            'author',
            'category.translations',
        ]);

        $categories = Category::query()
            ->where('is_active', true)
            ->with('translations')
            ->orderBy('slug')
            ->get([
                'id',
                'parent_id',
                'slug',
            ]);

        return Inertia::render('posts/Edit', [
            'post' => $post,
            'categories' => $categories,
            'locale' => $locale,
            'supportedLocales' => $supportedLocales,
        ]);
    }

    /**
     * Update the specified post.
     */
    public function update(
        PostRequest $request,
        Post $post
    ): RedirectResponse {
        Gate::authorize('update', $post);

        $this->postService->update(
            $post,
            $request->validated()
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.post_updated'),
        ]);

        return to_route('dash.posts.index');
    }

    /**
     * Remove the specified post.
     */
    public function destroy(
        Post $post
    ): RedirectResponse {
        if (request()->boolean('force')) {
            Gate::authorize('forceDelete', $post);
            $this->postService->forceDelete($post);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __(
                    'frontend.messages.post_permanently_deleted'
                ),
            ]);

            return back();
        }

        Gate::authorize('delete', $post);
        $this->postService->delete($post);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.post_deleted'),
        ]);

        return back();
    }

    /**
     * Restore the specified post.
     */
    public function restore(
        Post $post
    ): RedirectResponse {
        Gate::authorize('restore', $post);
        $this->postService->restore($post);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('frontend.messages.post_restored'),
        ]);

        return back();
    }
}
