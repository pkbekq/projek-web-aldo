<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Heart,
    Image as ImageIcon,
    Images,
    MessageCircle,
    Search,
    Sparkles,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import GalleryCard from '@/components/gallery/GalleryCard.vue';
import PhotoLightbox from '@/components/gallery/PhotoLightbox.vue';
import { postJson } from '@/lib/api';
import { formatNumber } from '@/lib/format';
import { SCHOOL } from '@/lib/school';
import {
    getLikedPhotoIds,
    getVisitorId,
    setPhotoLiked,
} from '@/lib/visitor';
import type {
    GalleryCategory,
    GalleryPhoto,
    GalleryStats,
} from '@/types/gallery';

const props = defineProps<{
    photos: GalleryPhoto[];
    categories: GalleryCategory[];
    stats: GalleryStats;
}>();

const photos = ref<GalleryPhoto[]>(props.photos);
const search = ref('');
const activeCategory = ref<number | 'all'>('all');
const visitorId = getVisitorId();
const likedIds = ref<Set<number>>(new Set(getLikedPhotoIds()));
const pendingLikes = ref<Set<number>>(new Set());
const activePhotoId = ref<number | null>(null);

const filteredPhotos = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return photos.value.filter((photo) => {
        const matchesCategory =
            activeCategory.value === 'all' ||
            photo.category_id === activeCategory.value;

        const matchesKeyword =
            keyword === '' || photo.title.toLowerCase().includes(keyword);

        return matchesCategory && matchesKeyword;
    });
});

const activePhoto = computed(
    () =>
        filteredPhotos.value.find(
            (photo) => photo.id === activePhotoId.value,
        ) ?? null,
);

const activeIndex = computed(() =>
    filteredPhotos.value.findIndex(
        (photo) => photo.id === activePhotoId.value,
    ),
);

const hasPrev = computed(() => activeIndex.value > 0);
const hasNext = computed(
    () =>
        activeIndex.value >= 0 &&
        activeIndex.value < filteredPhotos.value.length - 1,
);

function selectCategory(id: number | 'all'): void {
    activeCategory.value = id;
}

function openPhoto(photo: GalleryPhoto): void {
    activePhotoId.value = photo.id;
}

function closePhoto(): void {
    activePhotoId.value = null;
}

function showPrev(): void {
    if (hasPrev.value) {
        activePhotoId.value = filteredPhotos.value[activeIndex.value - 1].id;
    }
}

function showNext(): void {
    if (hasNext.value) {
        activePhotoId.value = filteredPhotos.value[activeIndex.value + 1].id;
    }
}

function isLiked(photoId: number): boolean {
    return likedIds.value.has(photoId);
}

function setLikedState(photoId: number, liked: boolean): void {
    const next = new Set(likedIds.value);

    if (liked) {
        next.add(photoId);
    } else {
        next.delete(photoId);
    }

    likedIds.value = next;
    setPhotoLiked(photoId, liked);
}

async function toggleLike(photo: GalleryPhoto): Promise<void> {
    if (pendingLikes.value.has(photo.id)) {
        return;
    }

    const wasLiked = isLiked(photo.id);
    const previousCount = photo.likes_count;

    pendingLikes.value = new Set([...pendingLikes.value, photo.id]);
    setLikedState(photo.id, !wasLiked);
    photo.likes_count = Math.max(0, previousCount + (wasLiked ? -1 : 1));

    try {
        const data = await postJson<{
            liked: boolean;
            likes_count: number;
        }>(`/photos/${photo.id}/like`, { visitor_id: visitorId });

        photo.likes_count = data.likes_count;
        setLikedState(photo.id, data.liked);
    } catch (error) {
        setLikedState(photo.id, wasLiked);
        photo.likes_count = previousCount;
        toast.error(
            error instanceof Error
                ? error.message
                : 'Like gagal disimpan. Coba lagi.',
        );
    } finally {
        const next = new Set(pendingLikes.value);
        next.delete(photo.id);
        pendingLikes.value = next;
    }
}

function updateCommentCount(photoId: number, count: number): void {
    const target = photos.value.find((photo) => photo.id === photoId);

    if (target) {
        target.comments_count = count;
    }
}

function resetFilters(): void {
    search.value = '';
    activeCategory.value = 'all';
}
</script>

<template>
    <Head :title="`Galeri Kegiatan - ${SCHOOL.name}`">
        <meta
            name="description"
            :content="`Dokumentasi kegiatan ${SCHOOL.name}. Lihat foto, beri like, dan tinggalkan komentar tanpa perlu login.`"
        />
    </Head>

    <!-- Hero -->
    <section class="relative overflow-hidden bg-slate-950 pb-28 text-white">
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-br from-sky-950 via-slate-950 to-emerald-950"
        />
        <div
            class="pointer-events-none absolute -top-24 -left-24 size-96 rounded-full bg-sky-500/25 blur-3xl"
        />
        <div
            class="pointer-events-none absolute -right-24 bottom-0 size-[28rem] rounded-full bg-emerald-500/20 blur-3xl"
        />
        <div
            class="pointer-events-none absolute inset-0 opacity-[0.07]"
            style="
                background-image: linear-gradient(
                        to right,
                        white 1px,
                        transparent 1px
                    ),
                    linear-gradient(to bottom, white 1px, transparent 1px);
                background-size: 56px 56px;
            "
        />

        <div
            class="relative mx-auto max-w-7xl px-4 pt-14 pb-4 sm:px-6 sm:pt-20 lg:px-8"
        >
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-emerald-200 backdrop-blur"
            >
                <Sparkles class="size-3.5" />
                Dokumentasi resmi sekolah
            </span>

            <h1
                class="mt-5 max-w-3xl text-4xl leading-[1.05] font-black tracking-tight sm:text-5xl lg:text-6xl"
            >
                Setiap momen,
                <span
                    class="bg-gradient-to-r from-sky-300 via-emerald-200 to-emerald-400 bg-clip-text text-transparent"
                >
                    layak dikenang.
                </span>
            </h1>

            <p
                class="mt-4 max-w-xl text-sm leading-relaxed text-slate-300 sm:text-base"
            >
                Jelajahi foto upacara, olahraga, wisuda, study tour, dan
                ekstrakurikuler. Klik foto untuk melihat cerita di baliknya,
                beri like, dan tinggalkan komentar — tanpa perlu login.
            </p>

            <dl class="mt-8 flex flex-wrap gap-3">
                <div
                    class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 backdrop-blur"
                >
                    <ImageIcon class="size-5 text-sky-300" />
                    <div>
                        <dt class="text-[11px] text-slate-400">Total foto</dt>
                        <dd class="text-lg leading-none font-bold tabular-nums">
                            {{ formatNumber(stats.photos) }}
                        </dd>
                    </div>
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 backdrop-blur"
                >
                    <Images class="size-5 text-emerald-300" />
                    <div>
                        <dt class="text-[11px] text-slate-400">Album</dt>
                        <dd class="text-lg leading-none font-bold tabular-nums">
                            {{ formatNumber(stats.categories) }}
                        </dd>
                    </div>
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 backdrop-blur"
                >
                    <Heart class="size-5 text-rose-300" />
                    <div>
                        <dt class="text-[11px] text-slate-400">Like</dt>
                        <dd class="text-lg leading-none font-bold tabular-nums">
                            {{ formatNumber(stats.likes) }}
                        </dd>
                    </div>
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 backdrop-blur"
                >
                    <MessageCircle class="size-5 text-amber-300" />
                    <div>
                        <dt class="text-[11px] text-slate-400">Komentar</dt>
                        <dd class="text-lg leading-none font-bold tabular-nums">
                            {{ formatNumber(stats.comments) }}
                        </dd>
                    </div>
                </div>
            </dl>
        </div>
    </section>

    <!-- Filter & galeri -->
    <section id="galeri" class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="relative z-10 -mt-14 rounded-3xl border border-border/70 bg-card p-4 shadow-xl shadow-slate-900/10 sm:p-5"
        >
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari judul foto, misalnya “wisuda” atau “futsal”…"
                    class="h-11 w-full rounded-xl border border-border bg-background pr-10 pl-10 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
                />
                <button
                    v-if="search"
                    type="button"
                    class="absolute top-1/2 right-2.5 inline-flex size-7 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground transition hover:bg-muted hover:text-foreground"
                    aria-label="Hapus pencarian"
                    @click="search = ''"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div
                id="kategori"
                class="mt-4 flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            >
                <button
                    type="button"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-semibold transition"
                    :class="
                        activeCategory === 'all'
                            ? 'bg-sky-600 text-white shadow-sm'
                            : 'border border-border bg-background text-foreground/80 hover:bg-muted'
                    "
                    @click="selectCategory('all')"
                >
                    Semua foto
                    <span class="opacity-70">{{ photos.length }}</span>
                </button>
                <button
                    v-for="category in categories"
                    :key="category.id"
                    type="button"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-semibold transition"
                    :class="
                        activeCategory === category.id
                            ? 'bg-sky-600 text-white shadow-sm'
                            : 'border border-border bg-background text-foreground/80 hover:bg-muted'
                    "
                    @click="selectCategory(category.id)"
                >
                    {{ category.name }}
                    <span class="opacity-70">{{ category.photos_count }}</span>
                </button>
            </div>
        </div>

        <div
            class="mt-8 flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
        >
            <p>
                Menampilkan
                <span class="font-semibold text-foreground">{{
                    filteredPhotos.length
                }}</span>
                dari {{ photos.length }} foto
            </p>
            <p class="text-xs">Klik foto untuk detail, like, dan komentar</p>
        </div>

        <div
            v-if="filteredPhotos.length > 0"
            class="mt-4 columns-1 gap-4 sm:columns-2 lg:columns-3 xl:columns-4"
        >
            <GalleryCard
                v-for="photo in filteredPhotos"
                :key="photo.id"
                :photo="photo"
                :liked="isLiked(photo.id)"
                @open="openPhoto(photo)"
                @like="toggleLike(photo)"
            />
        </div>

        <div
            v-else
            class="mt-6 flex flex-col items-center justify-center rounded-3xl border border-dashed bg-muted/30 px-6 py-20 text-center"
        >
            <span
                class="flex size-16 items-center justify-center rounded-2xl bg-background shadow-sm"
            >
                <Search class="size-7 text-muted-foreground" />
            </span>
            <h2 class="mt-4 text-lg font-bold">Foto tidak ditemukan</h2>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                Coba kata kunci lain atau tampilkan semua kategori untuk
                menjelajah seluruh galeri.
            </p>
            <button
                type="button"
                class="mt-5 inline-flex h-9 items-center rounded-lg bg-sky-600 px-4 text-sm font-semibold text-white transition hover:bg-sky-700"
                @click="resetFilters"
            >
                Tampilkan semua foto
            </button>
        </div>
    </section>

    <PhotoLightbox
        :photo="activePhoto"
        :liked="activePhoto ? isLiked(activePhoto.id) : false"
        :like-pending="
            activePhoto ? pendingLikes.has(activePhoto.id) : false
        "
        :has-prev="hasPrev"
        :has-next="hasNext"
        @close="closePhoto"
        @prev="showPrev"
        @next="showNext"
        @like="activePhoto && toggleLike(activePhoto)"
        @comments-updated="
            (count) =>
                activePhoto && updateCommentCount(activePhoto.id, count)
        "
    />
</template>
