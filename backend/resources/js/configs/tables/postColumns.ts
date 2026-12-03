import {
    Archive,
    CheckCircle,
    CircleX,
    Clock,
    Eye,
    Heart,
    ThumbsDown,
} from '@lucide/vue';

interface PostCategory {
    id: string;
    slug: string;
    translations: {
        locale: string;
        name: string;
    }[];
}

export function createPostColumns(
    t: Function,
    categories: PostCategory[],
    locale?: string,
) {
    /*
    |--------------------------------------------------------------------------
    | Category Options
    |--------------------------------------------------------------------------
    */

    const categoryOptions = Object.fromEntries(
        categories.map((category) => {
            const name =
                category.translations?.find(
                    (tr) => tr.locale === (locale ?? 'en'),
                )?.name ?? category.slug;

            return [
                String(category.id),
                {
                    label: name,
                },
            ];
        }),
    );

    return [
        /*
        |--------------------------------------------------------------------------
        | Image
        |--------------------------------------------------------------------------
        */

        {
            key: 'featured_image_url',
            type: 'image',
            label: t('posts.featured_image', 'Featured Image'),
            sortable: false,
            filterable: false,
        },

        /*
        |--------------------------------------------------------------------------
        | Title
        |--------------------------------------------------------------------------
        */

        {
            key: 'title',
            label: t('posts.title', 'Title'),
            sortable: false,
            filterable: true,
            filterType: 'text',
            filterKey: 'title',
            searchable: true,
        },

        /*
        |--------------------------------------------------------------------------
        | Category
        |--------------------------------------------------------------------------
        */

        {
            key: 'category.name',
            label: t('posts.category', 'Category'),
            sortable: false,
            filterable: true,
            filterType: 'select',
            filterKey: 'category_id',
            options: categoryOptions,
        },

        /*
        |--------------------------------------------------------------------------
        | Status
        |--------------------------------------------------------------------------
        */

        {
            key: 'status',
            label: t('posts.status', 'Status'),
            type: 'badge',
            filterable: true,
            sortable: true,
            filterType: 'select',

            options: {
                draft: {
                    label: t('posts.draft', 'Draft'),
                    color: 'gray',
                    icon: Clock,
                },

                published: {
                    label: t('posts.published', 'Published'),
                    color: 'green',
                    icon: CheckCircle,
                },

                scheduled: {
                    label: t('posts.scheduled', 'Scheduled'),
                    color: 'blue',
                    icon: Clock,
                },

                archived: {
                    label: t('posts.archived', 'Archived'),
                    color: 'red',
                    icon: Archive,
                },
            },
        },

        /*
        |--------------------------------------------------------------------------
        | Featured
        |--------------------------------------------------------------------------
        */

        {
            key: 'is_featured',
            label: t('posts.featured', 'Featured'),
            type: 'badge',
            filterable: true,
            sortable: true,
            filterType: 'select',

            options: {
                '1': {
                    label: t('app.yes', 'Yes'),
                    color: 'green',
                    icon: CheckCircle,
                },

                '0': {
                    label: t('app.no', 'No'),
                    color: 'gray',
                    icon: CircleX,
                },
            },
        },

        /*
        |--------------------------------------------------------------------------
        | Publication
        |--------------------------------------------------------------------------
        */

        {
            key: 'published_at',
            label: t('posts.published_at', 'Published At'),
            sortable: true,
            filterable: true,
            filterType: 'date-range',
        },

        /*
        |--------------------------------------------------------------------------
        | Statistics
        |--------------------------------------------------------------------------
        */

        {
            key: 'views_count',
            label: t('posts.views', 'Views'),
            type: 'number',
            sortable: true,
            filterable: false,
            icon: Eye,
        },

        {
            key: 'likes_count',
            label: t('posts.likes', 'Likes'),
            type: 'number',
            sortable: true,
            filterable: false,
            icon: Heart,
        },

        {
            key: 'dislikes_count',
            label: t('posts.dislikes', 'Dislikes'),
            type: 'number',
            sortable: true,
            filterable: false,
            icon: ThumbsDown,
        },

        /*
        |--------------------------------------------------------------------------
        | Timestamps
        |--------------------------------------------------------------------------
        */

        {
            key: 'created_at',
            label: t('app.created_at', 'Created At'),
            sortable: true,
            filterable: true,
            filterType: 'date-range',
        },

        {
            key: 'updated_at',
            label: t('app.updated_at', 'Updated At'),
            sortable: true,
            filterable: true,
            filterType: 'date-range',
        },

        {
            key: 'deleted_at',
            label: t('app.deleted_at', 'Deleted At'),
            sortable: true,
            filterable: true,
            filterType: 'date-range',
        },
    ];
}
