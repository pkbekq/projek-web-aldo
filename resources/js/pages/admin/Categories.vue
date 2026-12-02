<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    FolderOpen,
    Loader2,
    Pencil,
    Plus,
    Trash2,
    X,
} from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { GalleryCategory } from '@/types/gallery';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kategori',
                href: '/dashboard/categories',
            },
        ],
    },
});

defineProps<{
    categories: GalleryCategory[];
}>();

const newCategory = useForm({ name: '' });
const editingId = ref<number | null>(null);
const editName = ref('');
const editForm = useForm({ name: '' });

function addCategory(): void {
    newCategory.post('/dashboard/categories', {
        preserveScroll: true,
        onSuccess: () => newCategory.reset(),
    });
}

function startEdit(category: GalleryCategory): void {
    editingId.value = category.id;
    editName.value = category.name;
    editForm.clearErrors();
}

function cancelEdit(): void {
    editingId.value = null;
    editName.value = '';
    editForm.reset();
    editForm.clearErrors();
}

function saveEdit(category: GalleryCategory): void {
    editForm.name = editName.value;
    editForm.patch(`/dashboard/categories/${category.id}`, {
        preserveScroll: true,
        onSuccess: () => cancelEdit(),
    });
}

function deleteCategory(category: GalleryCategory): void {
    if (
        !window.confirm(
            `Hapus kategori "${category.name}"? Foto di dalamnya tetap ada, tetapi menjadi tanpa kategori.`,
        )
    ) {
        return;
    }

    router.delete(`/dashboard/categories/${category.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Kategori" />

    <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                Kategori / Album
            </h1>
            <p class="text-sm text-muted-foreground">
                Kelompokkan foto berdasarkan kegiatan seperti Upacara,
                Olahraga, Wisuda, Study Tour, atau Ekstrakurikuler.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_1.6fr]">
            <!-- Tambah -->
            <section class="h-fit rounded-2xl border bg-card p-5 shadow-sm">
                <h2 class="flex items-center gap-2 font-bold">
                    <Plus class="size-4 text-sky-600" />
                    Tambah kategori
                </h2>
                <form class="mt-4 space-y-3" @submit.prevent="addCategory">
                    <div class="grid gap-2">
                        <Label for="new-category">Nama kategori</Label>
                        <Input
                            id="new-category"
                            v-model="newCategory.name"
                            maxlength="40"
                            placeholder="Contoh: Pentas Seni"
                            required
                        />
                        <InputError :message="newCategory.errors.name" />
                    </div>
                    <Button
                        type="submit"
                        class="w-full bg-sky-600 text-white hover:bg-sky-700"
                        :disabled="newCategory.processing"
                    >
                        <Loader2
                            v-if="newCategory.processing"
                            class="size-4 animate-spin"
                        />
                        <Plus v-else class="size-4" />
                        Tambah kategori
                    </Button>
                </form>

                <p class="mt-4 text-xs leading-relaxed text-muted-foreground">
                    Slug URL dibuat otomatis dari nama kategori. Menghapus
                    kategori tidak menghapus fotonya.
                </p>
            </section>

            <!-- Daftar -->
            <section class="rounded-2xl border bg-card p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">Daftar kategori</h2>
                    <span class="text-xs text-muted-foreground"
                        >{{ categories.length }} kategori</span
                    >
                </div>

                <div
                    v-if="categories.length === 0"
                    class="mt-6 rounded-xl border border-dashed p-8 text-center"
                >
                    <FolderOpen
                        class="mx-auto size-8 text-muted-foreground"
                    />
                    <p class="mt-2 text-sm text-muted-foreground">
                        Belum ada kategori. Tambahkan kategori pertama.
                    </p>
                </div>

                <ul v-else class="mt-4 divide-y">
                    <li
                        v-for="category in categories"
                        :key="category.id"
                        class="py-3"
                    >
                        <form
                            v-if="editingId === category.id"
                            class="flex flex-wrap items-start gap-2"
                            @submit.prevent="saveEdit(category)"
                        >
                            <div class="min-w-0 flex-1">
                                <Input
                                    v-model="editName"
                                    maxlength="40"
                                    required
                                    autofocus
                                />
                                <InputError
                                    class="mt-1"
                                    :message="editForm.errors.name"
                                />
                            </div>
                            <Button
                                type="submit"
                                size="sm"
                                class="bg-sky-600 text-white hover:bg-sky-700"
                                :disabled="editForm.processing"
                            >
                                Simpan
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="cancelEdit"
                            >
                                <X class="size-3.5" />
                            </Button>
                        </form>

                        <div
                            v-else
                            class="flex items-center justify-between gap-3"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-muted"
                                >
                                    <FolderOpen
                                        class="size-4 text-muted-foreground"
                                    />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ category.name }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        /{{ category.slug }} ·
                                        {{ category.photos_count ?? 0 }} foto
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button
                                    type="button"
                                    class="rounded-lg p-2 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                                    aria-label="Ubah kategori"
                                    @click="startEdit(category)"
                                >
                                    <Pencil class="size-4" />
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg p-2 text-muted-foreground transition hover:bg-destructive/10 hover:text-destructive"
                                    aria-label="Hapus kategori"
                                    @click="deleteCategory(category)"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
