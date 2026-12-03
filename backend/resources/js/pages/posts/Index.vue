<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { PlusCircle } from '@lucide/vue';
import { computed } from 'vue';

import AdminTable from '@/components/tables/AdminTable.vue';
import Button from '@/components/ui/button/Button.vue';

import { useCrudDialogs } from '@/composables/useCrudDialogs';
import { useLang } from '@/composables/useLang';
import { useSoftDelete } from '@/composables/useSoftDelete';

import { createGlobalActions } from '@/configs/tables/globalActions';
import { createPostColumns } from '@/configs/tables/postColumns';
import { dashboard } from '@/routes';
import { withLocale } from '@/utils/index.js';


import CreatePostDialog from './CreatePostDialog.vue';
import EditPostDialog from './EditPostDialog.vue';
import ShowPostDialog from './ShowPostDialog.vue';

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
    translations: CategoryTranslation[];
}

interface Post {
    id: string;

    slug: string | null;

    image: string | null;
    image_url?: string | null;

    status: string;

    category_id: string | null;

    category?: Category | null;

    translations: PostTranslation[];

    created_at?: string;
    updated_at?: string;
    deleted_at?: string | null;
}

interface Props {
    posts: any;
    categories?: Category[];
    supportedLocales: string[];
}

const props = defineProps<Props>();

/*
|--------------------------------------------------------------------------
| Localization
|--------------------------------------------------------------------------
*/

const { t, locale } = useLang();

/*
|--------------------------------------------------------------------------
| Configuration
|--------------------------------------------------------------------------
*/

const endpoint = '/dashboard/posts';

/*
|--------------------------------------------------------------------------
| CRUD Dialogs
|--------------------------------------------------------------------------
*/

const {
    createOpen,
    showOpen,
    editOpen,
    selected,

    openCreate,
    openShow,
    openEdit,

    closeShow,
    closeEdit,
} = useCrudDialogs<Post>();

/*
|--------------------------------------------------------------------------
| Soft Deletes
|--------------------------------------------------------------------------
*/

const { deleteItem, restoreItem } = useSoftDelete({
    basePath: endpoint,
});

/*
|--------------------------------------------------------------------------
| Table Columns
|--------------------------------------------------------------------------
*/

const columns = computed(() =>
    createPostColumns(t, props.categories ?? [], locale.value),
);

/*
|--------------------------------------------------------------------------
| Table Actions
|--------------------------------------------------------------------------
*/

const actions = computed(() =>
    createGlobalActions(t, {
        openShow,
        openEdit,
    }),
);

/*
|--------------------------------------------------------------------------
| Breadcrumbs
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
            href: withLocale(endpoint),
        },
    ],
});
</script>

<template>
    <div>
        <Head :title="t('posts.title', 'Posts')" />

        <!-- Header -->
        <div class="m-3 flex items-center justify-between">
            <h1 class="text-2xl font-bold">
                {{ t('posts.title', 'Posts') }}
            </h1>

            <Button type="button" @click="openCreate">
                <PlusCircle />

                {{ t('posts.create', 'Create Post') }}
            </Button>
        </div>

        <!-- Posts Table -->
        <AdminTable
            table-key="posts-table"
            :title="t('posts.title', 'Posts')"
            :columns="columns"
            :data="posts"
            :endpoint="withLocale(endpoint)"
            :actions="actions"
            :enable-soft-deletes="true"
            @delete="deleteItem"
            @restore="restoreItem"
        />

        <!-- Create Dialog -->
        <CreatePostDialog
            v-model:open="createOpen"
            :categories="props.categories ?? []"
            :supported-locales="props.supportedLocales"
            :endpoint="withLocale(endpoint)"
        />

        <!-- Show Dialog -->
        <ShowPostDialog
            :open="showOpen"
            :post="selected"
            @update:open="
                (value) => {
                    if (!value) closeShow();
                }
            "
        />

        <!-- Edit Dialog -->
        <EditPostDialog
            :open="editOpen"
            :post="selected"
            :categories="props.categories ?? []"
            :supported-locales="props.supportedLocales"
            :endpoint="withLocale(endpoint)"
            @update:open="
                (value) => {
                    if (!value) closeEdit();
                }
            "
        />
    </div>
</template>
