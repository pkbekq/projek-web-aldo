<script setup lang="ts">
import {
    Calendar,
    ChevronLeft,
    ChevronRight,
    Heart,
    Loader2,
    MessageCircle,
    Send,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { getJson, postJson } from '@/lib/api';
import { formatDate, formatDateTime, formatNumber } from '@/lib/format';
import type { GalleryPhoto, PhotoComment } from '@/types/gallery';

const props = defineProps<{
    photo: GalleryPhoto | null;
    liked: boolean;
    likePending: boolean;
    hasPrev: boolean;
    hasNext: boolean;
}>();

const emit = defineEmits<{
    close: [];
    prev: [];
    next: [];
    like: [];
    'comments-updated': [count: number];
}>();

const comments = ref<PhotoComment[]>([]);
const commentCount = ref(0);
const loadingComments = ref(false);
const commentsError = ref('');
const submitting = ref(false);
const formError = ref('');

const form = reactive({
    name: '',
    content: '',
});

const contentLength = computed(() => form.content.length);

function rememberName(): void {
    try {
        form.name = localStorage.getItem('galeri:commenter-name') ?? form.name;
    } catch {
        // localStorage bisa diblokir; abaikan.
    }
}

async function loadComments(photoId: number): Promise<void> {
    loadingComments.value = true;
    commentsError.value = '';

    try {
        const data = await getJson<{
            comments: PhotoComment[];
            count: number;
        }>(`/photos/${photoId}/comments`);

        if (props.photo?.id !== photoId) {
            return;
        }

        comments.value = data.comments;
        commentCount.value = data.count;
    } catch {
        commentsError.value =
            'Komentar gagal dimuat. Periksa koneksi lalu coba lagi.';
    } finally {
        loadingComments.value = false;
    }
}

watch(
    () => props.photo?.id,
    (photoId) => {
        comments.value = [];
        formError.value = '';
        form.content = '';
        commentCount.value = props.photo?.comments_count ?? 0;
        rememberName();

        if (photoId) {
            void loadComments(photoId);
        }
    },
    { immediate: true },
);

async function submitComment(): Promise<void> {
    if (!props.photo || submitting.value) {
        return;
    }

    formError.value = '';
    const name = form.name.trim();
    const content = form.content.trim();

    if (name.length < 2) {
        formError.value = 'Nama minimal 2 karakter.';
        return;
    }

    if (content.length < 3) {
        formError.value = 'Komentar minimal 3 karakter.';
        return;
    }

    submitting.value = true;

    try {
        const data = await postJson<{
            comment: PhotoComment;
            count: number;
        }>(`/photos/${props.photo.id}/comments`, { name, content });

        comments.value = [data.comment, ...comments.value];
        commentCount.value = data.count;
        emit('comments-updated', data.count);
        form.content = '';

        try {
            localStorage.setItem('galeri:commenter-name', name);
        } catch {
            // abaikan bila localStorage diblokir
        }

        toast.success('Komentar berhasil dikirim. Terima kasih!');
    } catch (error) {
        formError.value =
            error instanceof Error
                ? error.message
                : 'Komentar gagal dikirim. Coba lagi.';
    } finally {
        submitting.value = false;
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (!props.photo) {
        return;
    }

    if (event.key === 'Escape') {
        emit('close');
    } else if (event.key === 'ArrowLeft' && props.hasPrev) {
        emit('prev');
    } else if (event.key === 'ArrowRight' && props.hasNext) {
        emit('next');
    }
}

watch(
    () => props.photo,
    (photo) => {
        const overlayOpen = photo !== null;

        document.body.style.overflow = overlayOpen ? 'hidden' : '';

        if (overlayOpen) {
            window.addEventListener('keydown', handleKeydown);
        } else {
            window.removeEventListener('keydown', handleKeydown);
        }
    },
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="photo"
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/95 p-0 backdrop-blur-sm sm:p-6"
                role="dialog"
                aria-modal="true"
                :aria-label="photo.title"
                @click.self="emit('close')"
            >
                <div
                    class="relative mx-auto flex min-h-full w-full max-w-7xl flex-col overflow-hidden bg-background shadow-2xl sm:min-h-0 sm:rounded-3xl lg:max-h-[90vh] lg:flex-row"
                >
                    <button
                        type="button"
                        class="absolute top-3 right-3 z-20 inline-flex size-9 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/70"
                        aria-label="Tutup foto"
                        @click="emit('close')"
                    >
                        <X class="size-5" />
                    </button>

                    <!-- Gambar -->
                    <div
                        class="relative flex min-h-[38vh] flex-1 items-center justify-center bg-slate-950 sm:min-h-[46vh] lg:min-h-[60vh]"
                    >
                        <img
                            :src="photo.image_url"
                            :alt="photo.title"
                            class="max-h-[52vh] w-auto max-w-full object-contain sm:max-h-[58vh] lg:max-h-[90vh]"
                        />

                        <button
                            v-if="hasPrev"
                            type="button"
                            class="absolute top-1/2 left-2 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75"
                            aria-label="Foto sebelumnya"
                            @click="emit('prev')"
                        >
                            <ChevronLeft class="size-6" />
                        </button>
                        <button
                            v-if="hasNext"
                            type="button"
                            class="absolute top-1/2 right-2 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75"
                            aria-label="Foto berikutnya"
                            @click="emit('next')"
                        >
                            <ChevronRight class="size-6" />
                        </button>

                        <div
                            class="absolute bottom-3 left-3 rounded-full bg-black/50 px-3 py-1 text-[11px] font-medium text-white/80 backdrop-blur"
                        >
                            Geser untuk melihat foto lain · Esc untuk menutup
                        </div>
                    </div>

                    <!-- Detail & komentar -->
                    <div
                        class="flex w-full flex-col overflow-y-auto bg-background p-5 sm:p-6 lg:w-[430px] lg:shrink-0"
                    >
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span
                                v-if="photo.category_name"
                                class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300"
                            >
                                {{ photo.category_name }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 text-muted-foreground"
                            >
                                <Calendar class="size-3.5" />
                                {{ formatDate(photo.event_date) }}
                            </span>
                        </div>

                        <h2
                            class="mt-3 text-2xl leading-tight font-bold tracking-tight"
                        >
                            {{ photo.title }}
                        </h2>

                        <p
                            v-if="photo.description"
                            class="mt-2 text-sm leading-relaxed whitespace-pre-line text-muted-foreground"
                        >
                            {{ photo.description }}
                        </p>

                        <div class="mt-5 flex items-center gap-3">
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition"
                                :class="
                                    liked
                                        ? 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
                                        : 'border-border bg-background text-foreground hover:border-rose-200 hover:text-rose-600'
                                "
                                :disabled="likePending"
                                :aria-pressed="liked"
                                @click="emit('like')"
                            >
                                <Heart
                                    class="size-4 transition"
                                    :class="
                                        liked ? 'scale-110 fill-current' : ''
                                    "
                                />
                                {{ liked ? 'Disukai' : 'Suka' }}
                                <span class="tabular-nums">{{
                                    formatNumber(photo.likes_count)
                                }}</span>
                            </button>
                            <span
                                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground"
                            >
                                <MessageCircle class="size-4" />
                                {{ formatNumber(commentCount) }} komentar
                            </span>
                        </div>

                        <div class="my-5 border-t"></div>

                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold">
                                Komentar
                                <span class="font-normal text-muted-foreground"
                                    >({{ formatNumber(commentCount) }})</span
                                >
                            </h3>
                        </div>

                        <div
                            class="mt-3 max-h-72 space-y-3 overflow-y-auto pr-1"
                        >
                            <div
                                v-if="loadingComments"
                                class="space-y-3"
                                aria-label="Memuat komentar"
                            >
                                <div
                                    v-for="i in 2"
                                    :key="i"
                                    class="animate-pulse space-y-1.5"
                                >
                                    <div
                                        class="h-3 w-24 rounded-full bg-muted"
                                    />
                                    <div
                                        class="h-3 w-full rounded-full bg-muted"
                                    />
                                </div>
                            </div>

                            <p
                                v-else-if="commentsError"
                                class="rounded-lg bg-destructive/10 p-3 text-sm text-destructive"
                            >
                                {{ commentsError }}
                            </p>

                            <p
                                v-else-if="comments.length === 0"
                                class="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground"
                            >
                                Belum ada komentar. Jadilah yang pertama memberi
                                kesan!
                            </p>

                            <div
                                v-for="comment in comments"
                                :key="comment.id"
                                class="flex gap-2.5"
                            >
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sky-100 to-emerald-100 text-xs font-bold text-sky-700 dark:from-sky-950 dark:to-emerald-950 dark:text-sky-300"
                                >
                                    {{ comment.name.charAt(0).toUpperCase() }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-baseline gap-x-2"
                                    >
                                        <p class="text-sm font-semibold">
                                            {{ comment.name }}
                                        </p>
                                        <p
                                            class="text-[11px] text-muted-foreground"
                                        >
                                            {{
                                                formatDateTime(
                                                    comment.created_at,
                                                )
                                            }}
                                        </p>
                                    </div>
                                    <p
                                        class="text-sm break-words whitespace-pre-line text-foreground/80"
                                    >
                                        {{ comment.content }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <form
                            class="mt-5 rounded-2xl border bg-muted/40 p-3"
                            @submit.prevent="submitComment"
                        >
                            <p class="mb-2 text-xs font-semibold">
                                Tinggalkan komentar
                            </p>
                            <input
                                v-model="form.name"
                                type="text"
                                maxlength="50"
                                required
                                placeholder="Nama kamu"
                                class="h-9 w-full rounded-lg border border-border bg-background px-3 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
                            />
                            <textarea
                                v-model="form.content"
                                rows="2"
                                maxlength="1000"
                                required
                                placeholder="Tulis komentar yang sopan..."
                                class="mt-2 w-full resize-none rounded-lg border border-border bg-background px-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
                            />
                            <div
                                class="mt-2 flex items-center justify-between gap-2"
                            >
                                <span class="text-[11px] text-muted-foreground"
                                    >{{ contentLength }}/1000</span
                                >
                                <button
                                    type="submit"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-sky-600 px-3 text-xs font-semibold text-white transition hover:bg-sky-700 disabled:opacity-60"
                                    :disabled="submitting"
                                >
                                    <Loader2
                                        v-if="submitting"
                                        class="size-3.5 animate-spin"
                                    />
                                    <Send v-else class="size-3.5" />
                                    Kirim
                                </button>
                            </div>
                            <p
                                v-if="formError"
                                class="mt-2 text-xs font-medium text-destructive"
                            >
                                {{ formError }}
                            </p>
                            <p class="mt-2 text-[10px] text-muted-foreground">
                                Maksimal 5 komentar per menit. Tanpa login,
                                tanpa email.
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
