<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Edit, Info } from '@lucide/vue';
import { computed } from 'vue';
import Button from '@/components/ui/button/Button.vue';

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import Label from '@/components/ui/label/Label.vue';

import { useLang } from '@/composables/useLang';

/*
|--------------------------------------------------------------------------
| Types
|--------------------------------------------------------------------------
*/

interface CategoryTranslation {
    locale: string;
    name: string;
    description: string | null;
}

interface Category {
    id: number | string;
    slug: string | null;
    image: string | null;
    image_url?: string | null;
    is_active: boolean;
    parent_id: number | string | null;
    translations: CategoryTranslation[];
    parent?: {
        id: number | string;
        translations?: CategoryTranslation[];
    } | null;
    parent_name?: string;
}

interface Props {
    open: boolean;
    category?: Category | null;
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
| Computed
|--------------------------------------------------------------------------
*/

const category = computed(() => props.category);

const existingImage = computed(() => {
    return category.value?.image_url ?? category.value?.image ?? null;
});

const currentLocaleName = computed(() => {
    return (
        category.value?.translations?.find((tr) => tr.locale === locale.value)?.name
        ?? category.value?.slug
        ?? '—'
    );
});

const parentName = computed(() => {
    return (
        category.value?.parent_name
        ?? t('app.main_category', 'Main Category')
    );
});

const localeLabel = (loc: string): string =>
    loc === 'ar' ? 'العربية' : 'English';

/*
|--------------------------------------------------------------------------
| Close
|--------------------------------------------------------------------------
*/

const closeModal = () => {
    emit('update:open', false);
};
</script>

<template>
    <Dialog
        :open="open"
        @update:open="emit('update:open', $event)"
    >
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <!-- Header -->
            <DialogHeader>
                <DialogTitle>
                    {{ currentLocaleName }}
                </DialogTitle>

                <DialogDescription>
                    {{
                        t(
                            'categories.show_subtitle',
                            'View category details.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="category"
                class="space-y-6"
            >
                <!-- Image -->
                <div
                    v-if="existingImage"
                    class="overflow-hidden rounded-lg border"
                >
                    <img
                        :src="existingImage"
                        :alt="currentLocaleName"
                        class="h-56 w-full object-cover"
                    />
                </div>

                <!-- Translations -->
                <div
                    v-if="category.translations && category.translations.length"
                    class="space-y-3"
                >
                    <Label>{{ t('categories.translations', 'Translations') }}</Label>

                    <div class="space-y-2">
                        <div
                            v-for="translation in category.translations"
                            :key="translation.locale"
                            class="rounded-md border bg-muted/30 p-3 space-y-1"
                            :dir="translation.locale === 'ar' ? 'rtl' : 'ltr'"
                        >
                            <div class="flex items-center gap-2 mb-2">
                                <span class="rounded bg-muted px-1.5 py-0.5 text-xs font-medium uppercase text-muted-foreground">
                                    {{ localeLabel(translation.locale) }}
                                </span>
                            </div>

                            <!-- Name -->
                            <div class="space-y-0.5">
                                <p class="text-xs text-muted-foreground">
                                    {{ t('categories.name', 'Name') }}
                                </p>
                                <div class="text-sm font-medium">
                                    {{ translation.name || '—' }}
                                </div>
                            </div>

                            <!-- Description -->
                            <div
                                v-if="translation.description"
                                class="space-y-0.5"
                            >
                                <p class="text-xs text-muted-foreground">
                                    {{ t('categories.description', 'Description') }}
                                </p>
                                <div class="text-sm whitespace-pre-wrap">
                                    {{ translation.description }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Slug -->
                <div class="space-y-1">
                    <Label>
                        {{ t('categories.slug', 'Slug') }}
                    </Label>

                    <div
                        class="rounded-md border bg-muted/50 px-3 py-2 font-mono text-sm"
                    >
                        {{ category.slug || '—' }}
                    </div>
                </div>

                <!-- Parent -->
                <div class="space-y-1">
                    <Label>
                        {{
                            t(
                                'categories.parent_category',
                                'Parent Category',
                            )
                        }}
                    </Label>

                    <div
                        class="rounded-md border bg-muted/50 px-3 py-2 text-sm"
                    >
                        {{ parentName }}
                    </div>
                </div>

                <!-- Status -->
                <div
                    class="flex items-center justify-between rounded-lg border p-4"
                >
                    <div>
                        <Label>
                            {{ t('app.status', 'Status') }}
                        </Label>

                        <p
                            class="mt-1 flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Info class="h-3 w-3" />

                            {{
                                category.is_active
                                    ? t('app.active', 'Active')
                                    : t('app.inactive', 'Inactive')
                            }}
                        </p>
                    </div>

                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            category.is_active
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{
                            category.is_active
                                ? t('app.active', 'Active')
                                : t('app.inactive', 'Inactive')
                        }}
                    </span>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-2 border-t pt-4">
                    <Button
                        type="button"
                        variant="outline"
                        @click="closeModal"
                    >
                        {{ t('app.close', 'Close') }}
                    </Button>

                    <Link
                        :href="`/${locale}/dashboard/categories/${category.id}/edit`"
                    >
                        <Button type="button">
                            <Edit class="mr-2 h-4 w-4" />

                            {{ t('app.edit', 'Edit') }}
                        </Button>
                    </Link>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
