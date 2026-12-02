<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    FolderOpen,
    Heart,
    Images,
    ImagePlus,
    MessageSquare,
} from '@lucide/vue';
import { formatDateTime, formatNumber } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: '/dashboard',
            },
        ],
    },
});

defineProps<{
    stats: {
        photos: number;
        categories: number;
        likes: number;
        comments: number;
    };
    popularPhotos: {
        id: number;
        title: string;
        thumb_url: string;
        category_name: string | null;
        likes_count: number;
    }[];
    recentComments: {
        id: number;
        name: string;
        content: string;
        created_at: string | null;
        photo_title: string | null;
    }[];
}>();

const statCards = [
    {
        key: 'photos' as const,
        label: 'Total foto',
        icon: Images,
        color: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
    },
    {
        key: 'categories' as const,
        label: 'Kategori',
        icon: FolderOpen,
        color: 'bg-violet-100 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
    },
    {
        key: 'likes' as const,
        label: 'Total like',
        icon: Heart,
        color: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
    },
    {
        key: 'comments' as const,
        label: 'Total komentar',
        icon: MessageSquare,
        color: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    },
];
</script>

<template>
    <Head title="Dashboard Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Dashboard Admin
                </h1>
                <p class="text-sm text-muted-foreground">
                    Ringkasan galeri sekolah dan aktivitas pengunjung.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link
                    href="/dashboard/photos"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-sky-600 px-4 text-sm font-semibold text-white transition hover:bg-sky-700"
                >
                    <ImagePlus class="size-4" />
                    Unggah foto
                </Link>
                <Link
                    href="/"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border px-4 text-sm font-semibold transition hover:bg-muted"
                >
                    Lihat galeri
                    <ArrowRight class="size-4" />
                </Link>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="card in statCards"
                :key="card.key"
                class="rounded-2xl border bg-card p-5 shadow-sm"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold text-muted-foreground">
                            {{ card.label }}
                        </p>
                        <p class="mt-2 text-3xl font-black tabular-nums">
                            {{ formatNumber(stats[card.key]) }}
                        </p>
                    </div>
                    <span
                        class="flex size-10 items-center justify-center rounded-xl"
                        :class="card.color"
                    >
                        <component :is="card.icon" class="size-5" />
                    </span>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border bg-card p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold">Foto terpopuler</h2>
                        <p class="text-xs text-muted-foreground">
                            Diurutkan dari jumlah like terbanyak.
                        </p>
                    </div>
                    <Link
                        href="/dashboard/photos"
                        class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400"
                    >
                        Semua foto
                    </Link>
                </div>

                <div
                    v-if="popularPhotos.length === 0"
                    class="mt-6 rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada foto. Unggah foto pertama dari menu Kelola Foto.
                </div>

                <ul v-else class="mt-4 divide-y">
                    <li
                        v-for="(photo, index) in popularPhotos"
                        :key="photo.id"
                        class="flex items-center gap-3 py-2.5"
                    >
                        <span
                            class="w-4 shrink-0 text-center text-xs font-bold text-muted-foreground"
                        >
                            {{ index + 1 }}
                        </span>
                        <img
                            :src="photo.thumb_url"
                            :alt="photo.title"
                            loading="lazy"
                            class="size-11 shrink-0 rounded-lg object-cover"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">
                                {{ photo.title }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ photo.category_name ?? 'Tanpa kategori' }}
                            </p>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-rose-500"
                        >
                            <Heart class="size-3.5 fill-current" />
                            {{ formatNumber(photo.likes_count) }}
                        </span>
                    </li>
                </ul>
            </section>

            <section class="rounded-2xl border bg-card p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold">Komentar terbaru</h2>
                        <p class="text-xs text-muted-foreground">
                            Pantau masukan pengunjung dan hapus jika tidak
                            pantas.
                        </p>
                    </div>
                    <Link
                        href="/dashboard/comments"
                        class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400"
                    >
                        Moderasi
                    </Link>
                </div>

                <div
                    v-if="recentComments.length === 0"
                    class="mt-6 rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada komentar dari pengunjung.
                </div>

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="comment in recentComments"
                        :key="comment.id"
                        class="rounded-xl border bg-muted/30 p-3"
                    >
                        <div class="flex flex-wrap items-baseline gap-x-2">
                            <p class="text-sm font-semibold">
                                {{ comment.name }}
                            </p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ formatDateTime(comment.created_at) }}
                            </p>
                        </div>
                        <p class="mt-1 line-clamp-2 text-sm text-foreground/80">
                            {{ comment.content }}
                        </p>
                        <p
                            class="mt-1 truncate text-[11px] text-muted-foreground"
                        >
                            pada: {{ comment.photo_title ?? 'Foto dihapus' }}
                        </p>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
