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
import { slugifyPreview, withLocale } from '@/utils';

const ROOT_VALUE = '__root__';

interface CategoryTranslation {
    locale: string;
    name: string;
    description: string | null;
}

interface ParentCategory {
    id: string;
    slug: string;
    translations: CategoryTranslation[];
}

interface Props {
    parentCategories: ParentCategory[];
    supportedLocales: string[];
}

const props = defineProps<Props>();

const { t, locale } = useLang();

setLayoutProps({
    breadcrumbs: [
        {
            title: t('dashboard.title', 'Dashboard'),
            href: dashboard(),
        },
        {
            title: t('categories.title', 'Categories'),
            href: withLocale('/dashboard/categories'),
        },
        {
            title: t('categories.create_title', 'New Category'),
            href: '',
        },
    ],
});

const pageTitle = computed(() =>
    t('categories.create_title', 'Create Category'),
);

const pageDescription = computed(() =>
    t(
        'categories.create_subtitle',
        'Create a new category and configure its details.',
    ),
);

/*
|--------------------------------------------------------------------------
| Locale tabs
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

// Build initial translations object for all supported locales
const buildInitialTranslations = () => {
    const translations: Record<string, { name: string; description: string }> = {};
    for (const loc of props.supportedLocales) {
        translations[loc] = { name: '', description: '' };
    }
    return translations;
};

const form = useForm({
    translations: buildInitialTranslations(),
    slug: '',
    image: null as File | null,
    is_active: true,
    parent_id: null as string | null,
});

/*
|--------------------------------------------------------------------------
| Parent Category
|--------------------------------------------------------------------------
*/

const selectedParentValue = computed(() => form.parent_id ?? ROOT_VALUE);

const handleParentChange = (value: string) => {
    form.parent_id = value === ROOT_VALUE ? null : value;
};

const getCategoryName = (category: ParentCategory): string => {
    return (
        category.translations?.find(
            (tr) => tr.locale === locale.value,
        )?.name ?? category.slug
    );
};

/*
|--------------------------------------------------------------------------
| Slug
|--------------------------------------------------------------------------
*/

const slugPreview = computed(() => {
    const value = form.slug.trim();
    const activeName = form.translations[activeLocale.value]?.name ?? '';
    return value ? slugifyPreview(value) : slugifyPreview(activeName);
});

/*
|--------------------------------------------------------------------------
| Submit
|--------------------------------------------------------------------------
*/

const submit = () => {
    form.post(withLocale('/dashboard/categories'), {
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
| Translation errors helper
|--------------------------------------------------------------------------
*/

const translationError = (loc: string, field: 'name' | 'description'): string | undefined => {
    return (form.errors as any)[`translations.${loc}.${field}`];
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
                        :href="`/${locale}/dashboard/categories`"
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
                    <!-- Translations tabs -->
                    <div class="space-y-3">
                        <!-- Tab headers -->
                        <div class="flex gap-1 rounded-lg border bg-muted/40 p-1">
                            <button
                                v-for="loc in props.supportedLocales"
                                :key="loc"
                                type="button"
                                class="flex-1 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                                :class="
                                    activeLocale === loc
                                        ? 'bg-background shadow-sm text-foreground'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="activeLocale = loc"
                            >
                                {{ localeLabel(loc) }}
                            </button>
                        </div>

                        <!-- Tab panels -->
                        <div
                            v-for="loc in props.supportedLocales"
                            :key="loc"
                            v-show="activeLocale === loc"
                            :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                            class="space-y-4"
                        >
                            <!-- Name -->
                            <FormInput
                                :id="`category-name-${loc}`"
                                v-model="form.translations[loc].name"
                                :label="t('categories.name', 'Name')"
                                type="text"
                                autocomplete="off"
                                :error="translationError(loc, 'name')"
                                :disabled="form.processing"
                                :required="loc === locale"
                            />

                            <!-- Description -->
                            <FormTextarea
                                :id="`category-description-${loc}`"
                                v-model="form.translations[loc].description"
                                :label="t('categories.description', 'Description')"
                                :error="translationError(loc, 'description')"
                                :disabled="form.processing"
                            />
                        </div>

                        <!-- Global translations error -->
                        <p
                            v-if="(form.errors as any).translations"
                            class="text-sm text-destructive"
                        >
                            {{ (form.errors as any).translations }}
                        </p>
                    </div>

                    <!-- Slug -->
                    <div class="space-y-2">
                        <FormInput
                            id="category-slug"
                            v-model="form.slug"
                            :label="t('categories.slug', 'Slug')"
                            type="text"
                            autocomplete="off"
                            :error="form.errors.slug"
                            :disabled="form.processing"
                        />

                        <!-- Slug Preview -->
                        <div
                            v-if="slugPreview"
                            class="rounded-md border bg-muted/50 px-3 py-2"
                        >
                            <div class="text-xs text-muted-foreground">
                                {{ t('categories.url_preview', 'URL Preview') }}
                            </div>

                            <div class="mt-1 font-mono text-sm break-all">
                                /categories/{{ slugPreview }}
                            </div>

                            <div
                                class="mt-1 flex items-center gap-2 text-xs text-muted-foreground"
                            >
                                <Info class="h-3 w-3" />

                                {{
                                    t(
                                        'categories.slug_preview_help',
                                        'The final slug is generated and validated by the server.',
                                    )
                                }}
                            </div>
                        </div>

                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Info class="h-3 w-3" />

                            {{
                                t(
                                    'categories.slug_note',
                                    'Leave empty to generate a slug automatically from the category name.',
                                )
                            }}
                        </p>
                    </div>

                    <!-- Parent Category -->
                    <div class="space-y-2">
                        <Label for="category-parent">
                            {{
                                t(
                                    'categories.parent_category',
                                    'Parent Category',
                                )
                            }}
                        </Label>

                        <Select
                            :model-value="selectedParentValue"
                            :disabled="form.processing"
                            @update:model-value="handleParentChange"
                        >
                            <SelectTrigger
                                id="category-parent"
                                :aria-invalid="!!form.errors.parent_id"
                            >
                                <SelectValue
                                    :placeholder="
                                        t(
                                            'categories.select_parent',
                                            'Select parent category',
                                        )
                                    "
                                />
                            </SelectTrigger>

                            <SelectContent>
                                <!-- Main Category -->
                                <SelectItem :value="ROOT_VALUE">
                                    {{
                                        t('app.main_category', 'Main Category')
                                    }}
                                </SelectItem>

                                <!-- Parent Categories -->
                                <SelectItem
                                    v-for="category in props.parentCategories"
                                    :key="String(category.id)"
                                    :value="String(category.id)"
                                >
                                    {{ getCategoryName(category) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <p
                            class="flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Info class="h-3 w-3" />

                            {{
                                t(
                                    'categories.parent_category_note',
                                    'Leave empty to create a root category.',
                                )
                            }}
                        </p>

                        <p
                            v-if="form.errors.parent_id"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.parent_id }}
                        </p>
                    </div>

                    <!-- Image -->
                    <ImageInput
                        v-model="form.image"
                        :label="t('categories.image', 'Category Image')"
                        :error="form.errors.image"
                        :disabled="form.processing"
                        :allowed-types="[
                            'image/png',
                            'image/jpeg',
                            'image/jpg',
                            'image/webp',
                        ]"
                        :max-size-m-b="5"
                    />

                    <!-- Active -->
                    <div
                        class="flex items-center justify-between rounded-lg border p-4"
                    >
                        <div class="space-y-1">
                            <Label>
                                {{ t('app.active', 'Active') }}
                            </Label>

                            <p
                                class="flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <Info class="h-3 w-3" />

                                {{
                                    t(
                                        'categories.active_note',
                                        'Active categories are available for use.',
                                    )
                                }}
                            </p>
                        </div>

                        <Switch
                            v-model="form.is_active"
                            :disabled="form.processing"
                        />
                    </div>

                    <p
                        v-if="form.errors.is_active"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.is_active }}
                    </p>
                </AppForm>
            </div>
        </div>
    </div>
</template>
