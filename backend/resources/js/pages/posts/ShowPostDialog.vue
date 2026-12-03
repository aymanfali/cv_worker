<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    CheckCircle,
    Clock,
    Edit,
    Eye,
    Heart,
    Info,
    Star,
    ThumbsDown,
} from '@lucide/vue';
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

interface PostTranslation {
    locale: string;
    title: string;
    excerpt: string | null;
    content: string | null;
}

interface CategoryTranslation {
    locale: string;
    name: string;
}

interface Category {
    id: string;
    slug: string;
    translations?: CategoryTranslation[];
    name?: string;
}

interface Author {
    id: string;
    name: string;
}

interface Post {
    id: string;
    slug: string | null;

    image: string | null;
    image_url?: string | null;

    status: string;

    is_featured: boolean;

    category_id: string | null;

    published_at: string | null;
    scheduled_at: string | null;

    reading_time: number | null;

    views_count: number;
    likes_count: number;
    dislikes_count: number;

    translations: PostTranslation[];

    category?: Category | null;
    author?: Author | null;
}

interface Props {
    open: boolean;
    post?: Post | null;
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

const post = computed(() => props.post);

const existingImage = computed(() => {
    return post.value?.image_url ?? post.value?.image ?? null;
});

const currentTranslation = computed(() => {
    if (!post.value) {
        return null;
    }

    return (
        post.value.translations?.find(
            (translation) => translation.locale === locale.value,
        ) ??
        post.value.translations?.[0] ??
        null
    );
});

const currentLocaleTitle = computed(() => {
    return currentTranslation.value?.title ?? post.value?.slug ?? '—';
});

const categoryName = computed(() => {
    const category = post.value?.category;

    if (!category) {
        return '—';
    }

    return (
        category.name ??
        category.translations?.find(
            (translation) => translation.locale === locale.value,
        )?.name ??
        category.translations?.[0]?.name ??
        category.slug
    );
});

const statusLabel = computed(() => {
    if (!post.value) {
        return '—';
    }

    return t(`posts.status.${post.value.status}`, post.value.status);
});

const formattedPublishedAt = computed(() => {
    if (!post.value?.published_at) {
        return '—';
    }

    return new Intl.DateTimeFormat(locale.value, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(post.value.published_at));
});

const formattedScheduledAt = computed(() => {
    if (!post.value?.scheduled_at) {
        return '—';
    }

    return new Intl.DateTimeFormat(locale.value, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(post.value.scheduled_at));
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
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <!-- Header -->
            <DialogHeader>
                <DialogTitle>
                    {{ currentLocaleTitle }}
                </DialogTitle>

                <DialogDescription>
                    {{ t('posts.show_subtitle', 'View post details.') }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="post" class="space-y-6">
                <!-- Featured Image -->
                <div
                    v-if="existingImage"
                    class="overflow-hidden rounded-lg border"
                >
                    <img
                        :src="existingImage"
                        :alt="currentLocaleTitle"
                        class="h-64 w-full object-cover"
                    />
                </div>

                <!-- Translations -->
                <div
                    v-if="post.translations && post.translations.length"
                    class="space-y-3"
                >
                    <Label>
                        {{ t('posts.translations', 'Translations') }}
                    </Label>

                    <div class="space-y-3">
                        <div
                            v-for="translation in post.translations"
                            :key="translation.locale"
                            class="space-y-3 rounded-md border bg-muted/30 p-4"
                            :dir="translation.locale === 'ar' ? 'rtl' : 'ltr'"
                        >
                            <!-- Locale -->
                            <div>
                                <span
                                    class="rounded bg-muted px-2 py-1 text-xs font-medium text-muted-foreground uppercase"
                                >
                                    {{ localeLabel(translation.locale) }}
                                </span>
                            </div>

                            <!-- Title -->
                            <div class="space-y-1">
                                <p class="text-xs text-muted-foreground">
                                    {{ t('posts.title', 'Title') }}
                                </p>

                                <div class="text-base font-semibold">
                                    {{ translation.title || '—' }}
                                </div>
                            </div>

                            <!-- Excerpt -->
                            <div v-if="translation.excerpt" class="space-y-1">
                                <p class="text-xs text-muted-foreground">
                                    {{ t('posts.excerpt', 'Excerpt') }}
                                </p>

                                <div class="text-sm whitespace-pre-wrap">
                                    {{ translation.excerpt }}
                                </div>
                            </div>

                            <!-- Content -->
                            <div v-if="translation.content" class="space-y-1">
                                <p class="text-xs text-muted-foreground">
                                    {{ t('posts.content', 'Content') }}
                                </p>

                                <div
                                    class="max-h-48 overflow-y-auto rounded-md border bg-background p-3 text-sm whitespace-pre-wrap"
                                >
                                    {{ translation.content }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Slug -->
                <div class="space-y-1">
                    <Label>
                        {{ t('posts.slug', 'Slug') }}
                    </Label>

                    <div
                        class="rounded-md border bg-muted/50 px-3 py-2 font-mono text-sm"
                    >
                        {{ post.slug || '—' }}
                    </div>
                </div>

                <!-- Category -->
                <div class="space-y-1">
                    <Label>
                        {{ t('posts.category', 'Category') }}
                    </Label>

                    <div
                        class="rounded-md border bg-muted/50 px-3 py-2 text-sm"
                    >
                        {{ categoryName }}
                    </div>
                </div>

                <!-- Author -->
                <div v-if="post.author" class="space-y-1">
                    <Label>
                        {{ t('posts.author', 'Author') }}
                    </Label>

                    <div
                        class="rounded-md border bg-muted/50 px-3 py-2 text-sm"
                    >
                        {{ post.author.name }}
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
                                statusLabel === 'published'
                                    ? t('posts.published')
                                    : statusLabel === 'scheduled'
                                      ? t('posts.scheduled')
                                      : statusLabel === 'archived'
                                        ? t('posts.archived')
                                        : '-'
                            }}
                        </p>
                    </div>

                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            post.status === 'published'
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : post.status === 'scheduled'
                                  ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                                  : post.status === 'draft'
                                    ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'
                                    : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{
                            statusLabel === 'published'
                                ? t('posts.published')
                                : statusLabel === 'scheduled'
                                  ? t('posts.scheduled')
                                  : statusLabel === 'archived'
                                    ? t('posts.archived')
                                    : '-'
                        }}
                    </span>
                </div>

                <!-- Featured -->
                <div
                    class="flex items-center justify-between rounded-lg border p-4"
                >
                    <div>
                        <Label>
                            {{ t('posts.featured', 'Featured Post') }}
                        </Label>

                        <p
                            class="mt-1 flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <Star class="h-3 w-3" />

                            {{
                                post.is_featured
                                    ? t(
                                          'posts.featured_yes',
                                          'This post is featured.',
                                      )
                                    : t(
                                          'posts.featured_no',
                                          'This post is not featured.',
                                      )
                            }}
                        </p>
                    </div>

                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            post.is_featured
                                ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{
                            post.is_featured
                                ? t('app.yes', 'Yes')
                                : t('app.no', 'No')
                        }}
                    </span>
                </div>

                <!-- Publishing Information -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <!-- Published At -->
                    <div class="space-y-1 rounded-lg border p-4">
                        <div class="flex items-center gap-2">
                            <CalendarClock
                                class="h-4 w-4 text-muted-foreground"
                            />

                            <Label>
                                {{ t('posts.published_at', 'Published At') }}
                            </Label>
                        </div>

                        <p class="text-sm">
                            {{ formattedPublishedAt }}
                        </p>
                    </div>

                    <!-- Scheduled At -->
                    <div class="space-y-1 rounded-lg border p-4">
                        <div class="flex items-center gap-2">
                            <Clock class="h-4 w-4 text-muted-foreground" />

                            <Label>
                                {{ t('posts.scheduled_at', 'Scheduled At') }}
                            </Label>
                        </div>

                        <p class="text-sm">
                            {{ formattedScheduledAt }}
                        </p>
                    </div>
                </div>

                <!-- Reading Time -->
                <div
                    class="flex items-center justify-between rounded-lg border p-4"
                >
                    <div>
                        <Label>
                            {{ t('posts.reading_time', 'Reading Time') }}
                        </Label>

                        <p class="mt-1 text-xs text-muted-foreground">
                            {{
                                t(
                                    'posts.reading_time_note',
                                    'Estimated time required to read this post.',
                                )
                            }}
                        </p>
                    </div>

                    <span class="flex items-center gap-2 text-sm font-medium">
                        <Clock class="h-4 w-4" />

                        {{ post.reading_time ? `${post.reading_time}` : '—' }}
                        {{ t('minutes', 'Minutes') }}
                    </span>
                </div>

                <!-- Statistics -->
                <div class="space-y-3">
                    <Label>
                        {{ t('posts.statistics', 'Statistics') }}
                    </Label>

                    <div class="grid grid-cols-3 gap-3">
                        <!-- Views -->
                        <div
                            class="space-y-1 rounded-lg border p-3 text-center"
                        >
                            <Eye
                                class="mx-auto h-5 w-5 text-muted-foreground"
                            />

                            <p class="text-lg font-semibold">
                                {{ post.views_count ?? 0 }}
                            </p>

                            <p class="text-xs text-muted-foreground">
                                {{ t('posts.views', 'Views') }}
                            </p>
                        </div>

                        <!-- Likes -->
                        <div
                            class="space-y-1 rounded-lg border p-3 text-center"
                        >
                            <Heart
                                class="mx-auto h-5 w-5 text-muted-foreground"
                            />

                            <p class="text-lg font-semibold">
                                {{ post.likes_count ?? 0 }}
                            </p>

                            <p class="text-xs text-muted-foreground">
                                {{ t('posts.likes', 'Likes') }}
                            </p>
                        </div>

                        <!-- Dislikes -->
                        <div
                            class="space-y-1 rounded-lg border p-3 text-center"
                        >
                            <ThumbsDown
                                class="mx-auto h-5 w-5 text-muted-foreground"
                            />

                            <p class="text-lg font-semibold">
                                {{ post.dislikes_count ?? 0 }}
                            </p>

                            <p class="text-xs text-muted-foreground">
                                {{ t('posts.dislikes', 'Dislikes') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-2 border-t pt-4">
                    <Button type="button" variant="outline" @click="closeModal">
                        {{ t('app.close', 'Close') }}
                    </Button>

                    <Link :href="`/${locale}/dashboard/posts/${post.id}/edit`">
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
