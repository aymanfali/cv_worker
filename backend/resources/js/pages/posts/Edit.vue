<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Info } from '@lucide/vue';
import { computed, ref } from 'vue';

import AppForm from '@/components/forms/AppForm.vue';
import FormInput from '@/components/inputs/FormInput.vue';
import FormTextarea from '@/components/inputs/FormTextarea.vue';
import ImageInput from '@/components/inputs/ImageInput.vue';
import Button from '@/components/ui/button/Button.vue';
import Label from '@/components/ui/label/Label.vue';

import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

import Switch from '@/components/ui/switch/Switch.vue';

import { useLang } from '@/composables/useLang';
import { dashboard } from '@/routes';
import { withLocale } from '@/utils';

const NO_CATEGORY_VALUE = '__none__';

interface CategoryTranslation {
    locale: string;
    name: string;
}

interface Category {
    id: string;
    slug: string;
    translations: CategoryTranslation[];
}

interface PostTranslation {
    locale: string;
    title: string;
    excerpt: string | null;
    content: string | null;
    meta_title: string | null;
    meta_description: string | null;
}

interface Post {
    id: string;
    slug: string | null;

    category_id: string | null;

    featured_image: string | null;
    featured_image_url?: string | null;

    status: string;

    published_at: string | null;
    scheduled_at?: string | null;

    is_featured: boolean;
    allow_comments: boolean;

    translations: PostTranslation[];
}

interface TranslationForm {
    title: string;
    excerpt: string;
    content: string;
    meta_title: string;
    meta_description: string;
}

interface Props {
    post: Post;
    categories: Category[];
    supportedLocales: string[];
}

const props = defineProps<Props>();

const { t, locale } = useLang();

/*
|--------------------------------------------------------------------------
| Breadcrumbs
|--------------------------------------------------------------------------
*/

const currentPostTitle =
    props.post.translations?.find(
        (translation) => translation.locale === locale.value,
    )?.title
    ?? props.post.slug
    ?? t('posts.edit_title', 'Edit Post');

setLayoutProps({
    breadcrumbs: [
        {
            title: t('dashboard.title', 'Dashboard'),
            href: dashboard(),
        },
        {
            title: t('posts.title', 'Posts'),
            href: withLocale('/dashboard/posts'),
        },
        {
            title: currentPostTitle,
            href: '',
        },
    ],
});

/*
|--------------------------------------------------------------------------
| Page
|--------------------------------------------------------------------------
*/

const pageTitle = computed(() =>
    t('posts.edit_title', 'Edit Post'),
);

const pageDescription = computed(() =>
    t(
        'posts.edit_subtitle',
        'Update the post details and publication settings.',
    ),
);

/*
|--------------------------------------------------------------------------
| Locale Tabs
|--------------------------------------------------------------------------
*/

const activeLocale = ref(locale.value);

const localeLabel = (loc: string): string =>
    loc === 'ar'
        ? 'العربية'
        : 'English';

/*
|--------------------------------------------------------------------------
| Translations
|--------------------------------------------------------------------------
*/

const buildTranslations = (): Record<string, TranslationForm> => {
    const result: Record<string, TranslationForm> = {};

    for (const loc of props.supportedLocales) {
        const existing = props.post.translations?.find(
            (translation) => translation.locale === loc,
        );

        result[loc] = {
            title: existing?.title ?? '',
            excerpt: existing?.excerpt ?? '',
            content: existing?.content ?? '',
            meta_title: existing?.meta_title ?? '',
            meta_description: existing?.meta_description ?? '',
        };
    }

    return result;
};

/*
|--------------------------------------------------------------------------
| Form
|--------------------------------------------------------------------------
*/

const form = useForm({
    translations: buildTranslations(),

    category_id:
        props.post.category_id !== null
            ? String(props.post.category_id)
            : null as string | null,

    featured_image: null as File | null,

    remove_featured_image: false,

    status: props.post.status ?? 'draft',

    published_at:
        (props.post.published_at ?? props.post.scheduled_at)
            ? (props.post.published_at ?? props.post.scheduled_at)!.slice(0, 16)
            : '',

    is_featured: Boolean(props.post.is_featured),

    allow_comments: Boolean(props.post.allow_comments),
});

/*
|--------------------------------------------------------------------------
| Existing Featured Image
|--------------------------------------------------------------------------
*/

const existingFeaturedImage = ref<string | null>(
    props.post.featured_image_url
    ?? props.post.featured_image
    ?? null,
);

const handleRemoveExistingImage = () => {
    form.remove_featured_image = true;
    form.featured_image = null;

    existingFeaturedImage.value = null;
};

/*
|--------------------------------------------------------------------------
| Category
|--------------------------------------------------------------------------
*/

const selectedCategoryValue = computed(
    () => form.category_id ?? NO_CATEGORY_VALUE,
);

const handleCategoryChange = (value: string) => {
    form.category_id =
        value === NO_CATEGORY_VALUE
            ? null
            : value;
};

const getCategoryName = (
    category: Category,
): string => {
    return (
        category.translations?.find(
            (translation) =>
                translation.locale === locale.value,
        )?.name
        ?? category.slug
    );
};

/*
|--------------------------------------------------------------------------
| Publishing
|--------------------------------------------------------------------------
*/

const isPublished = computed(
    () => form.status === 'published' || form.status === 'scheduled',
);

const publicationHelp = computed(() => {
    if (!form.published_at) {
        return t(
            'posts.publish_immediately_note',
            'Leave empty to publish immediately.',
        );
    }

    return t(
        'posts.schedule_note',
        'A future date will schedule the post for publication.',
    );
});

/*
|--------------------------------------------------------------------------
| Submit
|--------------------------------------------------------------------------
*/

const submit = () => {
    form
        .transform((data) => ({
            ...data,

            _method: 'PUT',

            remove_featured_image:
                data.remove_featured_image
                    ? 1
                    : 0,

            is_featured:
                data.is_featured
                    ? 1
                    : 0,

            allow_comments:
                data.allow_comments
                    ? 1
                    : 0,
        }))
        .post(
            `/${locale.value}/dashboard/posts/${props.post.id}`,
            {
                forceFormData: true,

                preserveScroll: true,
            },
        );
};

/*
|--------------------------------------------------------------------------
| Cancel
|--------------------------------------------------------------------------
*/

const cancel = () => {
    if (form.processing) {
        return;
    }

    window.history.back();
};

/*
|--------------------------------------------------------------------------
| Translation Errors
|--------------------------------------------------------------------------
*/

const translationError = (
    loc: string,
    field: keyof TranslationForm,
): string | undefined => {
    return (
        form.errors as Record<string, string>
    )[`translations.${loc}.${field}`];
};
</script>

<template>
    <Head :title="pageTitle" />

    <div
        class="mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 lg:px-8"
    >
        <!-- Header -->

        <div
            class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-3">
                    <Link
                        :href="withLocale('/dashboard/posts')"
                        preserve-scroll
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                        >
                            <ArrowLeft
                                class="h-4 w-4 rtl:rotate-180"
                            />

                            <span class="sr-only">
                                {{ t('app.back', 'Back') }}
                            </span>
                        </Button>
                    </Link>

                    <h1
                        class="text-2xl font-semibold tracking-tight"
                    >
                        {{ pageTitle }}
                    </h1>
                </div>

                <p
                    class="text-sm text-muted-foreground"
                >
                    {{ pageDescription }}
                </p>
            </div>
        </div>

        <!-- Form -->

        <div
            class="rounded-xl border bg-card shadow-sm"
        >
            <div class="p-6">
                <AppForm
                    :processing="form.processing"
                    :submit-text="t('app.update', 'Update')"
                    :processing-text="t('app.updating', 'Updating...')"
                    :cancel-text="t('app.cancel', 'Cancel')"
                    @submit="submit"
                    @cancel="cancel"
                >
                    <!-- ========================================== -->
                    <!-- Translations -->
                    <!-- ========================================== -->

                    <div class="space-y-3">
                        <div
                            class="flex gap-1 rounded-lg border bg-muted/40 p-1"
                        >
                            <button
                                v-for="loc in props.supportedLocales"
                                :key="loc"
                                type="button"
                                class="flex-1 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                                :class="
                                    activeLocale === loc
                                        ? 'bg-background text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="activeLocale = loc"
                            >
                                {{ localeLabel(loc) }}
                            </button>
                        </div>

                        <div
                            v-for="loc in props.supportedLocales"
                            :key="loc"
                            v-show="activeLocale === loc"
                            :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                            class="space-y-4"
                        >
                            <!-- Title -->

                            <FormInput
                                :id="`post-title-${loc}`"
                                v-model="form.translations[loc].title"
                                :label="t('posts.title', 'Title')"
                                type="text"
                                autocomplete="off"
                                :error="translationError(loc, 'title')"
                                :disabled="form.processing"
                                :required="loc === locale"
                            />

                            <!-- Excerpt -->

                            <FormTextarea
                                :id="`post-excerpt-${loc}`"
                                v-model="form.translations[loc].excerpt"
                                :label="t('posts.excerpt', 'Excerpt')"
                                :error="translationError(loc, 'excerpt')"
                                :disabled="form.processing"
                                max-words=15
                            />

                            <!-- Content -->

                            <FormTextarea
                                :id="`post-content-${loc}`"
                                v-model="form.translations[loc].content"
                                :label="t('posts.content', 'Content')"
                                :error="translationError(loc, 'content')"
                                :disabled="form.processing"
                                :required="loc === locale"
                            />

                            <!-- SEO -->

                            <div
                                class="space-y-4 rounded-lg border p-4"
                            >
                                <div class="space-y-1">
                                    <h3 class="font-medium">
                                        {{ t('posts.seo', 'SEO') }}
                                    </h3>

                                    <p
                                        class="text-sm text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'posts.seo_note',
                                                'Optional search engine metadata.',
                                            )
                                        }}
                                    </p>
                                </div>

                                <FormInput
                                    :id="`post-meta-title-${loc}`"
                                    v-model="
                                        form.translations[loc].meta_title
                                    "
                                    :label="
                                        t(
                                            'posts.meta_title',
                                            'Meta Title',
                                        )
                                    "
                                    type="text"
                                    :error="
                                        translationError(
                                            loc,
                                            'meta_title',
                                        )
                                    "
                                    :disabled="form.processing"
                                />

                                <FormTextarea
                                    :id="`post-meta-description-${loc}`"
                                    v-model="
                                        form.translations[loc]
                                            .meta_description
                                    "
                                    :label="
                                        t(
                                            'posts.meta_description',
                                            'Meta Description',
                                        )
                                    "
                                    :error="
                                        translationError(
                                            loc,
                                            'meta_description',
                                        )
                                    "
                                    :disabled="form.processing"
                                />
                            </div>
                        </div>

                        <p
                            v-if="
                                (
                                    form.errors as Record<string, string>
                                ).translations
                            "
                            class="text-sm text-destructive"
                        >
                            {{
                                (
                                    form.errors as Record<string, string>
                                ).translations
                            }}
                        </p>
                    </div>

                    <!-- ========================================== -->
                    <!-- Category -->
                    <!-- ========================================== -->

                    <div class="space-y-2">
                        <Label>
                            {{
                                t(
                                    'posts.category',
                                    'Category',
                                )
                            }}
                        </Label>

                        <Select
                            :model-value="selectedCategoryValue"
                            :disabled="form.processing"
                            @update:model-value="
                                handleCategoryChange
                            "
                        >
                            <SelectTrigger
                                :aria-invalid="
                                    !!form.errors.category_id
                                "
                            >
                                <SelectValue
                                    :placeholder="
                                        t(
                                            'posts.select_category',
                                            'Select category',
                                        )
                                    "
                                />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem
                                    :value="NO_CATEGORY_VALUE"
                                >
                                    {{
                                        t(
                                            'posts.not_categorized',
                                            'Not Categorized',
                                        )
                                    }}
                                </SelectItem>

                                <SelectItem
                                    v-for="category in props.categories"
                                    :key="category.id"
                                    :value="String(category.id)"
                                >
                                    {{
                                        getCategoryName(category)
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <p
                            v-if="form.errors.category_id"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.category_id }}
                        </p>
                    </div>

                    <!-- ========================================== -->
                    <!-- Featured Image -->
                    <!-- ========================================== -->

                    <div class="space-y-3">
                        <!-- Existing Image -->

                        <div
                            v-if="existingFeaturedImage"
                            class="space-y-2"
                        >
                            <Label>
                                {{
                                    t(
                                        'posts.current_featured_image',
                                        'Current Featured Image',
                                    )
                                }}
                            </Label>

                            <div
                                class="relative overflow-hidden rounded-lg border"
                            >
                                <img
                                    :src="existingFeaturedImage"
                                    :alt="
                                        t(
                                            'posts.featured_image',
                                            'Featured Image',
                                        )
                                    "
                                    class="max-h-80 w-full object-cover"
                                />

                                <div
                                    class="absolute right-3 top-3"
                                >
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        :disabled="form.processing"
                                        @click="
                                            handleRemoveExistingImage
                                        "
                                    >
                                        {{
                                            t(
                                                'app.remove',
                                                'Remove',
                                            )
                                        }}
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <!-- New Image -->

                        <ImageInput
                            v-model="form.featured_image"
                            :label="
                                existingFeaturedImage
                                    ? t(
                                          'posts.replace_featured_image',
                                          'Replace Featured Image',
                                      )
                                    : t(
                                          'posts.featured_image',
                                          'Featured Image',
                                      )
                            "
                            :error="form.errors.featured_image"
                            :disabled="form.processing"
                            :allowed-types="[
                                'image/png',
                                'image/jpeg',
                                'image/jpg',
                                'image/webp',
                            ]"
                            :max-size-m-b="5"
                        />
                    </div>

                    <!-- ========================================== -->
                    <!-- Status -->
                    <!-- ========================================== -->

                    <div class="space-y-2">
                        <Label>
                            {{
                                t(
                                    'posts.status',
                                    'Status',
                                )
                            }}
                        </Label>

                        <Select
                            v-model="form.status"
                            :disabled="form.processing"
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem value="draft">
                                    {{
                                        t(
                                            'posts.draft',
                                            'Draft',
                                        )
                                    }}
                                </SelectItem>

                                <SelectItem value="published">
                                    {{
                                        t(
                                            'posts.published',
                                            'Published',
                                        )
                                    }}
                                </SelectItem>

                                <SelectItem value="scheduled">
                                    {{
                                        t(
                                            'posts.scheduled',
                                            'Scheduled',
                                        )
                                    }}
                                </SelectItem>

                                <SelectItem value="archived">
                                    {{
                                        t(
                                            'posts.archived',
                                            'Archived',
                                        )
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <p
                            v-if="form.errors.status"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <!-- ========================================== -->
                    <!-- Publication Date -->
                    <!-- ========================================== -->

                    <div
                        v-if="isPublished"
                        class="space-y-2"
                    >
                        <FormInput
                            id="post-published-at"
                            v-model="form.published_at"
                            :label="
                                t(
                                    'posts.published_at',
                                    'Publication Date',
                                )
                            "
                            type="datetime-local"
                            :error="form.errors.published_at"
                            :disabled="form.processing"
                        />

                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Info class="h-3 w-3" />

                            {{ publicationHelp }}
                        </p>
                    </div>

                    <!-- ========================================== -->
                    <!-- Featured -->
                    <!-- ========================================== -->

                    <div
                        class="flex items-center justify-between rounded-lg border p-4"
                    >
                        <div class="space-y-1">
                            <Label>
                                {{
                                    t(
                                        'posts.featured',
                                        'Featured Post',
                                    )
                                }}
                            </Label>

                            <p
                                class="flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <Info class="h-3 w-3" />

                                {{
                                    t(
                                        'posts.featured_note',
                                        'Featured posts are highlighted on the website.',
                                    )
                                }}
                            </p>
                        </div>

                        <Switch
                            v-model="form.is_featured"
                            :disabled="form.processing"
                        />
                    </div>

                    <!-- ========================================== -->
                    <!-- Comments -->
                    <!-- ========================================== -->

                    <div
                        class="flex items-center justify-between rounded-lg border p-4"
                    >
                        <div class="space-y-1">
                            <Label>
                                {{
                                    t(
                                        'posts.allow_comments',
                                        'Allow Comments',
                                    )
                                }}
                            </Label>

                            <p
                                class="flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <Info class="h-3 w-3" />

                                {{
                                    t(
                                        'posts.allow_comments_note',
                                        'Allow visitors to comment on this post.',
                                    )
                                }}
                            </p>
                        </div>

                        <Switch
                            v-model="form.allow_comments"
                            :disabled="form.processing"
                        />
                    </div>
                </AppForm>
            </div>
        </div>
    </div>
</template>
