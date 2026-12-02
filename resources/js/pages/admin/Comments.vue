<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { MessageSquare, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { formatDateTime } from '@/lib/format';
import type { AdminComment } from '@/types/gallery';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Komentar',
                href: '/dashboard/comments',
            },
        ],
    },
});

const props = defineProps<{
    comments: AdminComment[];
    total: number;
}>();

const search = ref('');

const filteredComments = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    if (!keyword) {
        return props.comments;
    }

    return props.comments.filter(
        (comment) =>
            comment.name.toLowerCase().includes(keyword) ||
            comment.content.toLowerCase().includes(keyword) ||
            (comment.photo_title ?? '').toLowerCase().includes(keyword),
    );
});

function deleteComment(comment: AdminComment): void {
    if (
        !window.confirm(
            `Hapus komentar dari "${comment.name}"? Tindakan ini tidak bisa dibatalkan.`,
        )
    ) {
        return;
    }

    router.delete(`/dashboard/comments/${comment.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Moderasi Komentar" />

    <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Moderasi Komentar
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ total }} komentar masuk. Hapus komentar yang tidak
                    pantas, mengandung spam, atau kasar.
                </p>
            </div>

            <div class="relative w-full sm:w-72">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari nama, komentar, atau foto…"
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-sm outline-none focus:border-ring focus:ring-2 focus:ring-ring/50"
                />
            </div>
        </div>

        <div
            v-if="filteredComments.length === 0"
            class="rounded-2xl border border-dashed bg-card p-12 text-center"
        >
            <MessageSquare class="mx-auto size-9 text-muted-foreground" />
            <p class="mt-3 font-semibold">
                {{
                    comments.length === 0
                        ? 'Belum ada komentar'
                        : 'Tidak ada hasil'
                }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                {{
                    comments.length === 0
                        ? 'Komentar pengunjung akan tampil di sini untuk dimoderasi.'
                        : 'Coba kata kunci lain.'
                }}
            </p>
        </div>

        <div
            v-else
            class="overflow-hidden rounded-2xl border bg-card shadow-sm"
        >
            <ul class="divide-y">
                <li
                    v-for="comment in filteredComments"
                    :key="comment.id"
                    class="flex gap-3 p-4 transition hover:bg-muted/40 sm:p-5"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sky-100 to-emerald-100 text-sm font-bold text-sky-700 dark:from-sky-950 dark:to-emerald-950 dark:text-sky-300"
                    >
                        {{ comment.name.charAt(0).toUpperCase() }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline gap-x-2">
                            <p class="font-semibold">{{ comment.name }}</p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ formatDateTime(comment.created_at) }}
                            </p>
                        </div>
                        <p
                            class="mt-1 text-sm break-words whitespace-pre-line text-foreground/85"
                        >
                            {{ comment.content }}
                        </p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            pada foto:
                            <span class="font-medium text-foreground/80">{{
                                comment.photo_title ?? 'Foto dihapus'
                            }}</span>
                        </p>
                    </div>

                    <button
                        type="button"
                        class="h-fit shrink-0 rounded-lg p-2 text-muted-foreground transition hover:bg-destructive/10 hover:text-destructive"
                        aria-label="Hapus komentar"
                        @click="deleteComment(comment)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
