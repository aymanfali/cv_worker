<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Fullscreen, Info } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import AppForm from '@/components/forms/AppForm.vue';
import FormInput from '@/components/inputs/FormInput.vue';
import FormTextarea from '@/components/inputs/FormTextarea.vue';
import ImageInput from '@/components/inputs/ImageInput.vue';

import Button from '@/components/ui/button/Button.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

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
import { slugifyPreview } from '@/utils';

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

interface PostTranslation {
    locale: string;
    title: string;
    excerpt: string | null;
    content: string;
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
    open: boolean;
    categories: Category[];
    post?: Post | null;
    supportedLocales: string[];
}

/*
|--------------------------------------------------------------------------
| Props / Emits
|--------------------------------------------------------------------------
*/

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t, locale } = useLang();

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
| Mode
|--------------------------------------------------------------------------
*/

const isEditMode = computed(() => Boolean(props.post));

const dialogTitle = computed(() =>
    isEditMode.value
        ? t('posts.edit_title', 'Edit Post')
        : t('posts.create_title', 'Create Post'),
);

const dialogDescription = computed(() =>
    isEditMode.value
        ? t('posts.edit_subtitle', 'Update the post details.')
        : t(
              'posts.create_subtitle',
              'Create a new post and configure its details.',
          ),
);

const submitText = computed(() =>
    isEditMode.value ? t('app.update', 'Update') : t('app.create', 'Create'),
);

const processingText = computed(() =>
    isEditMode.value
        ? t('app.updating', 'Updating...')
        : t('app.creating', 'Creating...'),
);

/*
|--------------------------------------------------------------------------
| Translations
|--------------------------------------------------------------------------
*/

const buildTranslations = (): Record<string, TranslationForm> => {
    const result: Record<string, TranslationForm> = {};

    for (const loc of props.supportedLocales) {
        const existing = props.post?.translations?.find(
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

    slug: '',

    category_id: null as string | null,

    featured_image: null as File | null,

    remove_featured_image: false,

    status: 'draft',

    published_at: '',

    is_featured: false,

    allow_comments: true,
});

/*
|--------------------------------------------------------------------------
| Existing Image
|--------------------------------------------------------------------------
*/

const existingFeaturedImage = ref<string | null>(null);

/*
|--------------------------------------------------------------------------
| Modal State
|--------------------------------------------------------------------------
*/

const showModal = ref(props.open);

/*
|--------------------------------------------------------------------------
| Category
|--------------------------------------------------------------------------
*/

const selectedCategoryValue = computed(() => {
    return form.category_id ?? NO_CATEGORY_VALUE;
});

const handleCategoryChange = (value: string) => {
    form.category_id = value === NO_CATEGORY_VALUE ? null : value;
};

const getCategoryName = (category: Category): string => {
    return (
        category.translations?.find(
            (translation) => translation.locale === locale.value,
        )?.name ?? category.slug
    );
};

/*
|--------------------------------------------------------------------------
| Populate Form
|--------------------------------------------------------------------------
*/

const populateForm = () => {
    form.clearErrors();

    if (!props.post) {
        resetForm();

        return;
    }

    const translationsObj: Record<string, TranslationForm> = {};

    for (const loc of props.supportedLocales) {
        const existing = props.post.translations?.find(
            (translation) => translation.locale === loc,
        );

        translationsObj[loc] = {
            title: existing?.title ?? '',
            excerpt: existing?.excerpt ?? '',
            content: existing?.content ?? '',
            meta_title: existing?.meta_title ?? '',
            meta_description: existing?.meta_description ?? '',
        };
    }

    form.translations = translationsObj;

    form.slug = props.post.slug ?? '';

    form.category_id =
        props.post.category_id !== null && props.post.category_id !== undefined
            ? String(props.post.category_id)
            : null;

    form.featured_image = null;

    form.remove_featured_image = false;

    form.status = props.post.status ?? 'draft';

    const rawPublishedAt = props.post.published_at ?? props.post.scheduled_at;

    form.published_at = rawPublishedAt
        ? rawPublishedAt.slice(0, 16)
        : '';

    form.is_featured = Boolean(props.post.is_featured);

    form.allow_comments = Boolean(props.post.allow_comments);

    existingFeaturedImage.value =
        props.post.featured_image_url ?? props.post.featured_image ?? null;
};

/*
|--------------------------------------------------------------------------
| Remove Existing Image
|--------------------------------------------------------------------------
*/

const handleRemoveExistingImage = () => {
    form.remove_featured_image = true;

    form.featured_image = null;

    existingFeaturedImage.value = null;
};

/*
|--------------------------------------------------------------------------
| Watch Open
|--------------------------------------------------------------------------
*/

watch(
    () => props.open,
    (value) => {
        showModal.value = value;

        if (value) {
            populateForm();
        }
    },
);

/*
|--------------------------------------------------------------------------
| Watch Post
|--------------------------------------------------------------------------
*/

watch(
    () => props.post,
    () => {
        if (showModal.value) {
            populateForm();
        }
    },
);

/*
|--------------------------------------------------------------------------
| Watch Modal
|--------------------------------------------------------------------------
*/

watch(showModal, (value) => {
    emit('update:open', value);

    if (!value && !form.processing) {
        resetForm();
    }
});

/*
|--------------------------------------------------------------------------
| Slug
|--------------------------------------------------------------------------
*/

const slugPreview = computed(() => {
    const value = form.slug.trim();

    const activeTitle = form.translations[activeLocale.value]?.title ?? '';

    return value ? slugifyPreview(value) : slugifyPreview(activeTitle);
});

/*
|--------------------------------------------------------------------------
| Publication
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
    if (isEditMode.value && props.post) {
        form.transform((data) => ({
            ...data,

            _method: 'PUT',

            remove_featured_image: data.remove_featured_image ? 1 : 0,

            is_featured: data.is_featured ? 1 : 0,

            allow_comments: data.allow_comments ? 1 : 0,
        })).post(`/${locale.value}/dashboard/posts/${props.post.id}`, {
            forceFormData: true,

            preserveScroll: true,

            onSuccess: () => {
                closeModal();
            },
        });

        return;
    }

    form.post(`/${locale.value}/dashboard/posts`, {
        forceFormData: true,

        preserveScroll: true,

        onSuccess: () => {
            closeModal();
        },
    });
};

/*
|--------------------------------------------------------------------------
| Close
|--------------------------------------------------------------------------
*/

const closeModal = () => {
    if (form.processing) {
        return;
    }

    showModal.value = false;
};

/*
|--------------------------------------------------------------------------
| Reset
|--------------------------------------------------------------------------
*/

const resetForm = () => {
    form.reset();

    const translationsObj: Record<string, TranslationForm> = {};

    for (const loc of props.supportedLocales) {
        translationsObj[loc] = {
            title: '',
            excerpt: '',
            content: '',
            meta_title: '',
            meta_description: '',
        };
    }

    form.translations = translationsObj;

    form.slug = '';

    form.category_id = null;

    form.featured_image = null;

    form.remove_featured_image = false;

    form.status = 'draft';

    form.published_at = '';

    form.is_featured = false;

    form.allow_comments = true;

    existingFeaturedImage.value = null;

    form.clearErrors();

    activeLocale.value = locale.value;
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
    <Dialog v-model:open="showModal">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <!-- Header -->

            <DialogHeader>
                <DialogTitle>
                    {{ dialogTitle }}
                </DialogTitle>

                <DialogDescription>
                    {{ dialogDescription }}
                </DialogDescription>

                <Link
                    :href="
                        isEditMode
                            ? `/${locale}/dashboard/posts/${props.post?.id}/edit`
                            : `/${locale}/dashboard/posts/create`
                    "
                    class="flex justify-center"
                >
                    <Button variant="link" type="button">
                        <Fullscreen />

                        {{ t('app.view_full_page', 'View Full Page') }}
                    </Button>
                </Link>
            </DialogHeader>

            <AppForm
                :processing="form.processing"
                :submit-text="submitText"
                :processing-text="processingText"
                :cancel-text="t('app.cancel', 'Cancel')"
                @submit="submit"
                @cancel="closeModal"
            >
                <!-- ========================================== -->
                <!-- Translations -->
                <!-- ========================================== -->

                <div class="space-y-3">
                    <div class="flex gap-1 rounded-lg border bg-muted/40 p-1">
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

                        <FormTextarea
                            :id="`post-excerpt-${loc}`"
                            v-model="form.translations[loc].excerpt"
                            :label="t('posts.excerpt', 'Excerpt')"
                            :error="translationError(loc, 'excerpt')"
                            :disabled="form.processing"
                            max-words=15
                        />

                        <FormTextarea
                            :id="`post-content-${loc}`"
                            v-model="form.translations[loc].content"
                            :label="t('posts.content', 'Content')"
                            :error="translationError(loc, 'content')"
                            :disabled="form.processing"
                            :required="loc === locale"
                        />

                        <!-- SEO -->

                        <div class="space-y-4 rounded-lg border p-4">
                            <div class="space-y-1">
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

                            <FormInput
                                :id="`post-meta-title-${loc}`"
                                v-model="form.translations[loc].meta_title"
                                :label="t('posts.meta_title', 'Meta Title')"
                                type="text"
                                :error="translationError(loc, 'meta_title')"
                                :disabled="form.processing"
                            />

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
                                    translationError(loc, 'meta_description')
                                "
                                :disabled="form.processing"
                            />
                        </div>
                    </div>

                    <p
                        v-if="
                            (form.errors as Record<string, string>).translations
                        "
                        class="text-sm text-destructive"
                    >
                        {{
                            (form.errors as Record<string, string>).translations
                        }}
                    </p>
                </div>

                <!-- ========================================== -->
                <!-- Slug -->
                <!-- ========================================== -->

                <div class="space-y-2">
                    <FormInput
                        id="post-slug"
                        v-model="form.slug"
                        :label="t('posts.slug', 'Slug')"
                        type="text"
                        autocomplete="off"
                        :error="form.errors.slug"
                        :disabled="form.processing"
                    />

                    <div
                        v-if="slugPreview"
                        class="rounded-md border bg-muted/50 px-3 py-2"
                    >
                        <div class="text-xs text-muted-foreground">
                            {{ t('posts.url_preview', 'URL Preview') }}
                        </div>

                        <div class="mt-1 font-mono text-sm break-all">
                            /posts/{{ slugPreview }}
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- Category -->
                <!-- ========================================== -->

                <div class="space-y-2">
                    <Label>
                        {{ t('posts.category', 'Category') }}
                    </Label>

                    <Select
                        :model-value="selectedCategoryValue"
                        :disabled="form.processing"
                        @update:model-value="handleCategoryChange"
                    >
                        <SelectTrigger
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
                            <SelectItem :value="NO_CATEGORY_VALUE">
                                {{ t('posts.not_categorized', 'Not Categorized') }}
                            </SelectItem>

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

                <!-- ========================================== -->
                <!-- Featured Image -->
                <!-- ========================================== -->

                <ImageInput
                    v-model="form.featured_image"
                    :label="t('posts.featured_image', 'Featured Image')"
                    :error="form.errors.featured_image"
                    :disabled="form.processing"
                    :existing-image="existingFeaturedImage"
                    :allowed-types="[
                        'image/png',
                        'image/jpeg',
                        'image/jpg',
                        'image/webp',
                    ]"
                    :max-size-m-b="5"
                    @remove-existing="handleRemoveExistingImage"
                />

                <!-- ========================================== -->
                <!-- Status -->
                <!-- ========================================== -->

                <div class="space-y-2">
                    <Label>
                        {{ t('posts.status', 'Status') }}
                    </Label>

                    <Select v-model="form.status" :disabled="form.processing">
                        <SelectTrigger>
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

                <!-- ========================================== -->
                <!-- Publication Date -->
                <!-- ========================================== -->

                <div v-if="isPublished" class="space-y-2">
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
                            {{ t('posts.featured', 'Featured Post') }}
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
                            {{ t('posts.allow_comments', 'Allow Comments') }}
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
        </DialogContent>
    </Dialog>
</template>
