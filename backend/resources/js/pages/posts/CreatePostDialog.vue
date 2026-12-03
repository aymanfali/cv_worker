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
    id: string | number;
    slug: string;
    translations: CategoryTranslation[];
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
| Form
|--------------------------------------------------------------------------
*/

const buildInitialTranslations = () => {
    const translations: Record<string, TranslationForm> = {};

    for (const loc of props.supportedLocales) {
        translations[loc] = {
            title: '',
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
| Modal
|--------------------------------------------------------------------------
*/

const showModal = ref(props.open);

watch(
    () => props.open,
    (value) => {
        showModal.value = value;
    },
);

watch(showModal, (value) => {
    emit('update:open', value);

    if (!value && !form.processing) {
        resetForm();
    }
});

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
| Modal Actions
|--------------------------------------------------------------------------
*/

const closeModal = () => {
    if (form.processing) {
        return;
    }

    showModal.value = false;
};

const resetForm = () => {
    form.reset();

    form.translations = buildInitialTranslations();

    form.category_id = null;
    form.featured_image = null;
    form.status = 'draft';
    form.published_at = null;
    form.is_featured = false;
    form.allow_comments = true;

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
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <!-- Header -->
            <DialogHeader>
                <DialogTitle>
                    {{ t('posts.create_title', 'Create Post') }}
                </DialogTitle>

                <DialogDescription>
                    {{
                        t(
                            'posts.create_subtitle',
                            'Create a new post and configure its details.',
                        )
                    }}
                </DialogDescription>

                <!-- Full Page -->
                <Link
                    :href="`/${locale}/dashboard/posts/create`"
                    class="flex justify-center"
                >
                    <Button variant="link" type="button">
                        <Fullscreen class="h-4 w-4" />

                        {{ t('app.view_full_page', 'View Full Page') }}
                    </Button>
                </Link>
            </DialogHeader>

            <AppForm
                :processing="form.processing"
                :submit-text="t('app.create', 'Create')"
                :processing-text="t('app.creating', 'Creating...')"
                :cancel-text="t('app.cancel', 'Cancel')"
                @submit="submit"
                @cancel="closeModal"
            >
                <!-- ================================================= -->
                <!-- Translations -->
                <!-- ================================================= -->

                <div class="space-y-3">
                    <!-- Tabs -->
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

                    <!-- Panels -->
                    <div
                        v-for="loc in props.supportedLocales"
                        :key="loc"
                        v-show="activeLocale === loc"
                        :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                        class="space-y-4"
                    >
                        <!-- Title -->
                        <FormInput
                            :id="`dialog-post-title-${loc}`"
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
                            :id="`dialog-post-excerpt-${loc}`"
                            v-model="form.translations[loc].excerpt"
                            :label="t('posts.excerpt', 'Excerpt')"
                            :error="translationError(loc, 'excerpt')"
                            :disabled="form.processing"
                            max-words=15
                        />

                        <!-- Content -->
                        <FormTextarea
                            :id="`dialog-post-content-${loc}`"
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

                            <!-- Meta Title -->
                            <FormInput
                                :id="`dialog-post-meta-title-${loc}`"
                                v-model="form.translations[loc].meta_title"
                                :label="t('posts.meta_title', 'Meta Title')"
                                type="text"
                                :error="translationError(loc, 'meta_title')"
                                :disabled="form.processing"
                            />

                            <!-- Meta Description -->
                            <FormTextarea
                                :id="`dialog-post-meta-description-${loc}`"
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

                    <!-- Global Error -->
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

                <!-- ================================================= -->
                <!-- Category -->
                <!-- ================================================= -->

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

                <!-- ================================================= -->
                <!-- Publication Date -->
                <!-- ================================================= -->

                <div v-if="showPublishedAt" class="space-y-2">
                    <FormInput
                        id="dialog-post-published-at"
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

                <!-- ================================================= -->
                <!-- Comments -->
                <!-- ================================================= -->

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
