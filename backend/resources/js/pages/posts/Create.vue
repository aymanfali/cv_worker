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

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

const NO_CATEGORY_VALUE = '__none__';

/*
|--------------------------------------------------------------------------
| Types
|--------------------------------------------------------------------------
*/

interface CategoryTranslation {
    locale: string;
    name: string;
}

interface Category {
    id: string;
    slug: string;
    translations: CategoryTranslation[];
}

interface TranslationForm {
    title: string;
    slug: string;
    excerpt: string;
    content: string;
    meta_title: string;
    meta_description: string;
}

interface Props {
    categories: Category[];
    supportedLocales: string[];
}

/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/

const props = defineProps<Props>();

/*
|--------------------------------------------------------------------------
| Composables
|--------------------------------------------------------------------------
*/

const { t, locale } = useLang();

/*
|--------------------------------------------------------------------------
| Layout
|--------------------------------------------------------------------------
*/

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
            title: t('posts.create_title', 'New Post'),
            href: '',
        },
    ],
});

/*
|--------------------------------------------------------------------------
| Page
|--------------------------------------------------------------------------
*/

const pageTitle = computed(() => t('posts.create_title', 'Create Post'));

const pageDescription = computed(() =>
    t(
        'posts.create_subtitle',
        'Create a new post and configure its content and publication settings.',
    ),
);

/*
|--------------------------------------------------------------------------
| Locale Tabs
|--------------------------------------------------------------------------
*/

const activeLocale = ref(locale.value);

const localeLabel = (loc: string): string =>
    loc === 'ar' ? 'العربية' : 'English';

/*
|--------------------------------------------------------------------------
| Form
|--------------------------------------------------------------------------
*/

const buildInitialTranslations = () => {
    const translations: Record<string, TranslationForm> = {};

    for (const loc of props.supportedLocales) {
        translations[loc] = {
            title: '',
            slug: '',
            excerpt: '',
            content: '',
            meta_title: '',
            meta_description: '',
        };
    }

    return translations;
};

const form = useForm({
    translations: buildInitialTranslations(),

    category_id: null as string | null,

    featured_image: null as File | null,

    status: 'draft',

    published_at: null as string | null,

    is_featured: false,

    allow_comments: true,
});

/*
|--------------------------------------------------------------------------
| Category
|--------------------------------------------------------------------------
*/

const selectedCategoryValue = computed(
    () => form.category_id ?? NO_CATEGORY_VALUE,
);

const handleCategoryChange = (value: string) => {
    form.category_id = value === NO_CATEGORY_VALUE ? null : value;
};

const getCategoryName = (category: Category): string => {
    return (
        category.translations?.find((tr) => tr.locale === locale.value)?.name ??
        category.slug
    );
};

/*
|--------------------------------------------------------------------------
| Publishing
|--------------------------------------------------------------------------
*/

const showPublishedAt = computed(
    () => form.status === 'published' || form.status === 'scheduled',
);

const publishedAtHelp = computed(() => {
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
    form.post(withLocale('/dashboard/posts'), {
        forceFormData: true,
        preserveScroll: true,
    });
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
    return (form.errors as Record<string, string>)[
        `translations.${loc}.${field}`
    ];
};
</script>

<template>
    <Head :title="pageTitle" />

    <div class="mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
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
                        <Button type="button" variant="ghost" size="icon">
                            <ArrowLeft class="h-4 w-4 rtl:rotate-180" />

                            <span class="sr-only">
                                {{ t('app.back', 'Back') }}
                            </span>
                        </Button>
                    </Link>

                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ pageTitle }}
                    </h1>
                </div>

                <p class="text-sm text-muted-foreground">
                    {{ pageDescription }}
                </p>
            </div>
        </div>

        <!-- Form Card -->
        <div class="rounded-xl border bg-card shadow-sm">
            <div class="p-6">
                <AppForm
                    :processing="form.processing"
                    :submit-text="t('app.create', 'Create')"
                    :processing-text="t('app.creating', 'Creating...')"
                    :cancel-text="t('app.cancel', 'Cancel')"
                    @submit="submit"
                    @cancel="cancel"
                >
                    <!-- ================================================= -->
                    <!-- Translations -->
                    <!-- ================================================= -->

                    <div class="space-y-3">
                        <!-- Tabs -->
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

                        <!-- Translation Panels -->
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
                                :label="t('posts.post_title', 'Title')"
                                type="text"
                                autocomplete="off"
                                :error="translationError(loc, 'title')"
                                :disabled="form.processing"
                                :required="loc === locale"
                            />

                            <!-- Translation Slug -->
                            <FormInput
                                :id="`post-slug-${loc}`"
                                v-model="form.translations[loc].slug"
                                :label="t('posts.slug', 'Slug')"
                                type="text"
                                autocomplete="off"
                                :error="translationError(loc, 'slug')"
                                :disabled="form.processing"
                            />

                            <p
                                class="flex items-center gap-2 text-xs text-muted-foreground"
                            >
                                <Info class="h-3 w-3" />

                                {{
                                    t(
                                        'posts.slug_note',
                                        'Leave empty to generate a slug automatically from the post title.',
                                    )
                                }}
                            </p>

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

                            <!-- SEO Section -->
                            <div class="space-y-4 rounded-lg border p-4">
                                <div>
                                    <h3 class="font-medium">
                                        {{ t('posts.seo', 'SEO') }}
                                    </h3>

                                    <p class="text-sm text-muted-foreground">
                                        {{
                                            t(
                                                'posts.seo_note',
                                                'Optional search engine metadata.',
                                            )
                                        }}
                                    </p>
                                </div>

                                <!-- Meta Title -->
                                <FormInput
                                    :id="`post-meta-title-${loc}`"
                                    v-model="form.translations[loc].meta_title"
                                    :label="t('posts.meta_title', 'Meta Title')"
                                    type="text"
                                    :error="translationError(loc, 'meta_title')"
                                    :disabled="form.processing"
                                />

                                <!-- Meta Description -->
                                <FormTextarea
                                    :id="`post-meta-description-${loc}`"
                                    v-model="
                                        form.translations[loc].meta_description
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

                        <!-- Global Translation Error -->
                        <p
                            v-if="
                                (form.errors as Record<string, string>)
                                    .translations
                            "
                            class="text-sm text-destructive"
                        >
                            {{
                                (form.errors as Record<string, string>)
                                    .translations
                            }}
                        </p>
                    </div>

                    <!-- ================================================= -->
                    <!-- Category -->
                    <!-- ================================================= -->

                    <div class="space-y-2">
                        <Label for="post-category">
                            {{ t('posts.category', 'Category') }}
                        </Label>

                        <Select
                            :model-value="selectedCategoryValue"
                            :disabled="form.processing"
                            @update:model-value="handleCategoryChange"
                        >
                            <SelectTrigger
                                id="post-category"
                                :aria-invalid="!!form.errors.category_id"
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
                                <!-- No Category -->
                                <SelectItem :value="NO_CATEGORY_VALUE">
                                    {{ t('posts.not_categorized', 'Not Categorized') }}
                                </SelectItem>

                                <!-- Categories -->
                                <SelectItem
                                    v-for="category in props.categories"
                                    :key="String(category.id)"
                                    :value="String(category.id)"
                                >
                                    {{ getCategoryName(category) }}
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

                    <!-- ================================================= -->
                    <!-- Featured Image -->
                    <!-- ================================================= -->

                    <ImageInput
                        v-model="form.featured_image"
                        :label="t('posts.featured_image', 'Featured Image')"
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

                    <!-- ================================================= -->
                    <!-- Status -->
                    <!-- ================================================= -->

                    <div class="space-y-2">
                        <Label for="post-status">
                            {{ t('posts.status', 'Status') }}
                        </Label>

                        <Select
                            v-model="form.status"
                            :disabled="form.processing"
                        >
                            <SelectTrigger id="post-status">
                                <SelectValue />
                            </SelectTrigger>

                            <SelectContent>
                                <SelectItem value="draft">
                                    {{ t('posts.draft', 'Draft') }}
                                </SelectItem>

                                <SelectItem value="published">
                                    {{ t('posts.published', 'Published') }}
                                </SelectItem>

                                <SelectItem value="scheduled">
                                    {{ t('posts.scheduled', 'Scheduled') }}
                                </SelectItem>

                                <SelectItem value="archived">
                                    {{ t('posts.archived', 'Archived') }}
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

                    <!-- ================================================= -->
                    <!-- Publication Date -->
                    <!-- ================================================= -->

                    <div v-if="showPublishedAt" class="space-y-2">
                        <FormInput
                            id="post-published-at"
                            v-model="form.published_at"
                            :label="t('posts.published_at', 'Publication Date')"
                            type="datetime-local"
                            :error="form.errors.published_at"
                            :disabled="form.processing"
                        />

                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Info class="h-3 w-3" />

                            {{ publishedAtHelp }}
                        </p>
                    </div>

                    <!-- ================================================= -->
                    <!-- Featured -->
                    <!-- ================================================= -->

                    <div
                        class="flex items-center justify-between rounded-lg border p-4"
                    >
                        <div class="space-y-1">
                            <Label>
                                {{ t('posts.featured', 'Featured Post') }}
                            </Label>

                            <p
                                class="flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <Info class="h-3 w-3" />

                                {{
                                    t(
                                        'posts.featured_note',
                                        'Featured posts can be highlighted on the website.',
                                    )
                                }}
                            </p>
                        </div>

                        <Switch
                            v-model="form.is_featured"
                            :disabled="form.processing"
                        />
                    </div>

                    <!-- ================================================= -->
                    <!-- Comments -->
                    <!-- ================================================= -->

                    <div
                        class="flex items-center justify-between rounded-lg border p-4"
                    >
                        <div class="space-y-1">
                            <Label>
                                {{
                                    t('posts.allow_comments', 'Allow Comments')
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
