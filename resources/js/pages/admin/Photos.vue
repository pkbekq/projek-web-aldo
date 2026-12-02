<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Heart,
    ImagePlus,
    Loader2,
    MessageSquare,
    Pencil,
    Trash2,
    UploadCloud,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatNumber } from '@/lib/format';
import type { AdminPhoto, GalleryCategory } from '@/types/gallery';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kelola Foto',
                href: '/dashboard/photos',
            },
        ],
    },
});

const props = defineProps<{
    photos: AdminPhoto[];
    categories: Pick<GalleryCategory, 'id' | 'name'>[];
}>();

const MAX_FILE_SIZE = 5 * 1024 * 1024;
const MAX_FILES = 20;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const TODAY = new Date().toISOString().slice(0, 10);

type SelectedFile = {
    file: File;
    preview: string;
    title: string;
};

const fileInput = ref<HTMLInputElement | null>(null);
const selectedFiles = ref<SelectedFile[]>([]);
const isDragging = ref(false);
const uploadProgress = ref(0);
const sharedDescription = ref('');
const editingPhoto = ref<AdminPhoto | null>(null);
const editImagePreview = ref<string | null>(null);

const uploadForm = useForm({
    photos: [] as File[],
    titles: [] as string[],
    descriptions: [] as string[],
    category_id: '',
    event_date: '',
});

const editForm = useForm({
    title: '',
    description: '',
    category_id: '',
    event_date: '',
    image: null as File | null,
});

const totalFiles = computed(() => selectedFiles.value.length);

function titleError(index: number): string | undefined {
    const errors = uploadForm.errors as Record<string, string | undefined>;

    return errors[`titles.${index}`] ?? errors.titles;
}

function titleFromFileName(fileName: string): string {
    return fileName
        .replace(/\.[^.]+$/, '')
        .replace(/[-_]+/g, ' ')
        .trim()
        .slice(0, 120);
}

function addFiles(files: FileList | File[]): void {
    const incoming = Array.from(files);
    const accepted: SelectedFile[] = [];

    for (const file of incoming) {
        if (totalFiles.value + accepted.length >= MAX_FILES) {
            toast.warning(`Maksimal ${MAX_FILES} foto sekali unggah.`);
            break;
        }

        if (!ACCEPTED_TYPES.includes(file.type)) {
            toast.error(`${file.name}: format harus JPG, PNG, atau WebP.`);
            continue;
        }

        if (file.size > MAX_FILE_SIZE) {
            toast.error(`${file.name}: ukuran melebihi 5 MB.`);
            continue;
        }

        accepted.push({
            file,
            preview: URL.createObjectURL(file),
            title: titleFromFileName(file.name),
        });
    }

    selectedFiles.value = [...selectedFiles.value, ...accepted];
}

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;

    if (target.files) {
        addFiles(target.files);
    }

    target.value = '';
}

function onDrop(event: DragEvent): void {
    isDragging.value = false;

    if (event.dataTransfer?.files) {
        addFiles(event.dataTransfer.files);
    }
}

function removeFile(index: number): void {
    const [removed] = selectedFiles.value.splice(index, 1);

    if (removed) {
        URL.revokeObjectURL(removed.preview);
    }
}

function submitUpload(): void {
    if (selectedFiles.value.length === 0) {
        toast.error('Pilih minimal satu foto terlebih dahulu.');
        return;
    }

    if (selectedFiles.value.some((item) => item.title.trim() === '')) {
        toast.error('Setiap foto harus punya judul.');
        return;
    }

    uploadForm.photos = selectedFiles.value.map((item) => item.file);
    uploadForm.titles = selectedFiles.value.map((item) =>
        item.title.trim(),
    );
    uploadForm.descriptions = selectedFiles.value.map(() =>
        sharedDescription.value.trim(),
    );

    uploadForm.transform((data) => ({
        ...data,
        category_id: data.category_id === '' ? null : data.category_id,
        event_date: data.event_date === '' ? null : data.event_date,
    }));

    uploadForm.post('/dashboard/photos', {
        forceFormData: true,
        preserveScroll: true,
        onProgress: (progress) => {
            uploadProgress.value = progress?.percentage ?? 0;
        },
        onSuccess: () => {
            selectedFiles.value.forEach((item) =>
                URL.revokeObjectURL(item.preview),
            );
            selectedFiles.value = [];
            sharedDescription.value = '';
            uploadProgress.value = 0;
            uploadForm.reset();
        },
        onFinish: () => {
            uploadProgress.value = 0;
        },
    });
}

function openEdit(photo: AdminPhoto): void {
    editingPhoto.value = photo;
    editImagePreview.value = photo.thumb_url;
    editForm.clearErrors();
    editForm.title = photo.title;
    editForm.description = photo.description ?? '';
    editForm.category_id = photo.category_id ? String(photo.category_id) : '';
    editForm.event_date = photo.event_date ?? '';
    editForm.image = null;
}

function closeEdit(): void {
    editingPhoto.value = null;
    editImagePreview.value = null;
    editForm.reset();
    editForm.clearErrors();
}

function onEditImageChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    if (!file) {
        return;
    }

    if (!ACCEPTED_TYPES.includes(file.type)) {
        toast.error('Format foto harus JPG, PNG, atau WebP.');
        target.value = '';
        return;
    }

    if (file.size > MAX_FILE_SIZE) {
        toast.error('Ukuran foto maksimal 5 MB.');
        target.value = '';
        return;
    }

    editForm.image = file;

    if (editImagePreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(editImagePreview.value);
    }

    editImagePreview.value = URL.createObjectURL(file);
}

function submitEdit(): void {
    if (!editingPhoto.value) {
        return;
    }

    editForm.transform((data) => ({
        ...data,
        _method: 'patch',
        category_id: data.category_id === '' ? null : data.category_id,
        event_date: data.event_date === '' ? null : data.event_date,
    }));

    editForm.post(`/dashboard/photos/${editingPhoto.value.id}`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => closeEdit(),
    });
}

function deletePhoto(photo: AdminPhoto): void {
    if (
        !window.confirm(
            `Hapus foto "${photo.title}"? Like dan komentarnya juga akan terhapus.`,
        )
    ) {
        return;
    }

    router.delete(`/dashboard/photos/${photo.id}`, { preserveScroll: true });
}

onBeforeUnmount(() => {
    selectedFiles.value.forEach((item) => URL.revokeObjectURL(item.preview));

    if (editImagePreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(editImagePreview.value);
    }
});
</script>

<template>
    <Head title="Kelola Foto" />

    <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Kelola Foto</h1>
            <p class="text-sm text-muted-foreground">
                Unggah beberapa foto sekaligus, lengkapi judul dan kategori,
                lalu edit atau hapus kapan saja.
            </p>
        </div>

        <!-- Form unggah -->
        <section class="rounded-2xl border bg-card p-4 shadow-sm sm:p-6">
            <div class="flex items-center gap-2">
                <span
                    class="flex size-9 items-center justify-center rounded-xl bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300"
                >
                    <ImagePlus class="size-5" />
                </span>
                <div>
                    <h2 class="font-bold">Unggah foto baru</h2>
                    <p class="text-xs text-muted-foreground">
                        JPG, PNG, atau WebP · maksimal 5 MB per foto · otomatis
                        dikompres &amp; di-resize.
                    </p>
                </div>
            </div>

            <div
                class="mt-5 rounded-2xl border-2 border-dashed p-6 text-center transition"
                :class="
                    isDragging
                        ? 'border-sky-500 bg-sky-50 dark:bg-sky-950/40'
                        : 'border-border bg-muted/30 hover:border-sky-400'
                "
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="onDrop"
                @click="fileInput?.click()"
            >
                <UploadCloud
                    class="mx-auto size-9 text-muted-foreground"
                />
                <p class="mt-3 text-sm font-semibold">
                    Tarik &amp; lepas foto di sini, atau klik untuk memilih
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Bisa pilih banyak foto sekaligus (maks. 20).
                </p>
                <input
                    ref="fileInput"
                    type="file"
                    class="hidden"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    @click.stop
                    @change="onFileChange"
                />
            </div>

            <InputError class="mt-2" :message="uploadForm.errors.photos" />

            <div
                v-if="selectedFiles.length > 0"
                class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
            >
                <div
                    v-for="(item, index) in selectedFiles"
                    :key="item.preview"
                    class="flex gap-3 rounded-xl border bg-background p-2.5"
                >
                    <img
                        :src="item.preview"
                        :alt="item.title"
                        class="size-20 shrink-0 rounded-lg object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <Label
                            :for="`title-${index}`"
                            class="text-[11px] font-semibold text-muted-foreground"
                        >
                            Judul foto {{ index + 1 }}
                        </Label>
                        <Input
                            :id="`title-${index}`"
                            v-model="item.title"
                            maxlength="120"
                            class="mt-1 h-8 text-sm"
                            placeholder="Judul foto"
                        />
                        <InputError class="mt-1" :message="titleError(index)" />
                        <p class="mt-1 truncate text-[10px] text-muted-foreground">
                            {{ (item.file.size / 1024 / 1024).toFixed(1) }} MB
                        </p>
                    </div>
                    <button
                        type="button"
                        class="h-fit rounded-md p-1.5 text-muted-foreground transition hover:bg-destructive/10 hover:text-destructive"
                        aria-label="Hapus dari daftar"
                        @click="removeFile(index)"
                    >
                        <X class="size-4" />
                    </button>
                </div>
            </div>

            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="category">Kategori / album</Label>
                    <select
                        id="category"
                        v-model="uploadForm.category_id"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none focus:border-ring focus:ring-2 focus:ring-ring/50"
                    >
                        <option value="">Tanpa kategori</option>
                        <option
                            v-for="category in categories"
                            :key="category.id"
                            :value="category.id"
                        >
                            {{ category.name }}
                        </option>
                    </select>
                    <InputError :message="uploadForm.errors.category_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="event_date">Tanggal kegiatan</Label>
                    <Input
                        id="event_date"
                        v-model="uploadForm.event_date"
                        type="date"
                        :max="TODAY"
                    />
                    <InputError :message="uploadForm.errors.event_date" />
                </div>

                <div class="grid gap-2">
                    <Label for="shared-description">
                        Deskripsi (opsional)
                    </Label>
                    <textarea
                        id="shared-description"
                        v-model="sharedDescription"
                        rows="3"
                        maxlength="1000"
                        placeholder="Berlaku untuk semua foto yang diunggah. Bisa diubah per foto setelahnya."
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus:border-ring focus:ring-2 focus:ring-ring/50"
                    />
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <Button
                    type="button"
                    class="bg-sky-600 text-white hover:bg-sky-700"
                    :disabled="uploadForm.processing || totalFiles === 0"
                    @click="submitUpload"
                >
                    <Loader2
                        v-if="uploadForm.processing"
                        class="size-4 animate-spin"
                    />
                    <UploadCloud v-else class="size-4" />
                    Unggah {{ totalFiles > 0 ? `${totalFiles} foto` : 'foto' }}
                </Button>
                <p class="text-xs text-muted-foreground">
                    Foto akan di-resize otomatis agar website tetap cepat.
                </p>
            </div>

            <div
                v-if="uploadForm.processing"
                class="mt-3 h-2 overflow-hidden rounded-full bg-muted"
            >
                <div
                    class="h-full rounded-full bg-sky-600 transition-all"
                    :style="{ width: `${uploadProgress}%` }"
                />
            </div>
        </section>

        <!-- Daftar foto -->
        <section>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold">
                    Semua foto
                    <span class="text-sm font-normal text-muted-foreground"
                        >({{ photos.length }})</span
                    >
                </h2>
            </div>

            <div
                v-if="photos.length === 0"
                class="mt-4 rounded-2xl border border-dashed bg-card p-10 text-center"
            >
                <p class="font-semibold">Belum ada foto</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Mulai dengan mengunggah foto kegiatan sekolah di atas.
                </p>
            </div>

            <div
                v-else
                class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
            >
                <article
                    v-for="photo in photos"
                    :key="photo.id"
                    class="overflow-hidden rounded-2xl border bg-card shadow-sm"
                >
                    <img
                        :src="photo.thumb_url"
                        :alt="photo.title"
                        loading="lazy"
                        class="aspect-[4/3] w-full object-cover"
                    />
                    <div class="p-4">
                        <span
                            class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300"
                        >
                            {{ photo.category_name ?? 'Tanpa kategori' }}
                        </span>
                        <h3 class="mt-2 line-clamp-2 font-semibold">
                            {{ photo.title }}
                        </h3>
                        <div
                            class="mt-2 flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span class="inline-flex items-center gap-1">
                                <CalendarDays class="size-3.5" />
                                {{ formatDate(photo.event_date) }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <Heart class="size-3.5" />
                                {{ formatNumber(photo.likes_count) }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <MessageSquare class="size-3.5" />
                                {{ formatNumber(photo.comments_count) }}
                            </span>
                        </div>

                        <div class="mt-4 flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="flex-1"
                                @click="openEdit(photo)"
                            >
                                <Pencil class="size-3.5" />
                                Edit
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                @click="deletePhoto(photo)"
                            >
                                <Trash2 class="size-3.5" />
                                Hapus
                            </Button>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </div>

    <!-- Dialog edit -->
    <Dialog
        :open="editingPhoto !== null"
        @update:open="(open) => !open && closeEdit()"
    >
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Edit foto</DialogTitle>
                <DialogDescription>
                    Perbarui judul, deskripsi, kategori, tanggal, atau ganti
                    gambarnya.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submitEdit">
                <img
                    v-if="editImagePreview"
                    :src="editImagePreview"
                    alt="Pratinjau foto"
                    class="h-40 w-full rounded-xl object-cover"
                />

                <div class="grid gap-2">
                    <Label for="edit-image">Ganti gambar (opsional)</Label>
                    <input
                        id="edit-image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="text-sm"
                        @change="onEditImageChange"
                    />
                    <InputError :message="editForm.errors.image" />
                </div>

                <div class="grid gap-2">
                    <Label for="edit-title">Judul</Label>
                    <Input
                        id="edit-title"
                        v-model="editForm.title"
                        maxlength="120"
                        required
                    />
                    <InputError :message="editForm.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="edit-description">Deskripsi</Label>
                    <textarea
                        id="edit-description"
                        v-model="editForm.description"
                        rows="3"
                        maxlength="1000"
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus:border-ring focus:ring-2 focus:ring-ring/50"
                    />
                    <InputError :message="editForm.errors.description" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="edit-category">Kategori</Label>
                        <select
                            id="edit-category"
                            v-model="editForm.category_id"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none focus:border-ring focus:ring-2 focus:ring-ring/50"
                        >
                            <option value="">Tanpa kategori</option>
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                        <InputError :message="editForm.errors.category_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="edit-date">Tanggal kegiatan</Label>
                        <Input
                            id="edit-date"
                            v-model="editForm.event_date"
                            type="date"
                            :max="TODAY"
                        />
                        <InputError :message="editForm.errors.event_date" />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="closeEdit"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        class="bg-sky-600 text-white hover:bg-sky-700"
                        :disabled="editForm.processing"
                    >
                        <Loader2
                            v-if="editForm.processing"
                            class="size-4 animate-spin"
                        />
                        Simpan perubahan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
