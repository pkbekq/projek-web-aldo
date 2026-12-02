<script setup lang="ts">
import { Heart, Images, MessageCircle } from '@lucide/vue';
import { ref } from 'vue';
import { formatDate, formatNumber } from '@/lib/format';
import type { GalleryPhoto } from '@/types/gallery';

defineProps<{
    photo: GalleryPhoto;
    liked: boolean;
}>();

const emit = defineEmits<{
    open: [];
    like: [];
}>();

const loaded = ref(false);
</script>

<template>
    <article class="mb-4 break-inside-avoid">
        <div
            class="group relative cursor-zoom-in overflow-hidden rounded-2xl border border-border/60 bg-muted shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-slate-900/10"
            role="button"
            tabindex="0"
            :aria-label="`Buka foto ${photo.title}`"
            @click="emit('open')"
            @keydown.enter="emit('open')"
            @keydown.space.prevent="emit('open')"
        >
            <div
                v-if="!loaded"
                class="aspect-[4/3] w-full animate-pulse bg-gradient-to-br from-slate-200 to-slate-100 dark:from-slate-800 dark:to-slate-700"
            />

            <img
                :src="photo.thumb_url"
                :alt="photo.title"
                loading="lazy"
                decoding="async"
                class="w-full transition duration-700 group-hover:scale-[1.03]"
                :class="
                    loaded ? 'opacity-100' : 'absolute inset-0 h-full opacity-0'
                "
                @load="loaded = true"
                @error="loaded = true"
            />

            <span
                v-if="photo.category_name"
                class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-black/55 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur-md"
            >
                <Images class="size-3" />
                {{ photo.category_name }}
            </span>

            <div
                class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent p-4 pt-14 opacity-0 transition duration-300 group-hover:opacity-100 group-focus-visible:opacity-100"
            >
                <p class="line-clamp-2 text-sm font-semibold text-white">
                    {{ photo.title }}
                </p>
                <p class="mt-0.5 text-[11px] text-white/70">
                    {{ formatDate(photo.event_date) }}
                </p>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2 px-1.5 pt-2">
            <p class="min-w-0 truncate text-sm font-medium text-foreground/90">
                {{ photo.title }}
            </p>
            <div
                class="flex shrink-0 items-center gap-3 text-xs text-muted-foreground"
            >
                <button
                    type="button"
                    class="inline-flex items-center gap-1 transition hover:text-rose-500"
                    :class="liked ? 'text-rose-500' : ''"
                    :aria-label="liked ? 'Batal suka' : 'Suka foto ini'"
                    @click.stop="emit('like')"
                >
                    <Heart
                        class="size-3.5"
                        :class="liked ? 'fill-current' : ''"
                    />
                    {{ formatNumber(photo.likes_count) }}
                </button>
                <span class="inline-flex items-center gap-1">
                    <MessageCircle class="size-3.5" />
                    {{ formatNumber(photo.comments_count) }}
                </span>
            </div>
        </div>
    </article>
</template>
