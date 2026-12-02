<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    AtSign,
    Clock,
    Mail,
    MapPin,
    Moon,
    Phone,
    Sun,
} from '@lucide/vue';
import { computed, onMounted } from 'vue';
import SchoolLogo from '@/components/gallery/SchoolLogo.vue';
import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/composables/useAppearance';
import { MAPS_EMBED_URL, MAPS_LINK_URL, SCHOOL } from '@/lib/school';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => Boolean(user.value?.is_admin));

const { appearance, updateAppearance } = useAppearance();

onMounted(() => {
    // Sinkronkan tombol dengan preferensi yang tersimpan.
    if (!localStorage.getItem('appearance')) {
        appearance.value = 'system';
    }
});

const isDark = computed(
    () =>
        appearance.value === 'dark' ||
        (appearance.value === 'system' &&
            typeof window !== 'undefined' &&
            window.matchMedia('(prefers-color-scheme: dark)').matches),
);

function toggleTheme(): void {
    updateAppearance(isDark.value ? 'light' : 'dark');
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header
            class="sticky top-0 z-40 border-b border-border/60 bg-background/85 backdrop-blur-xl"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <Link href="/" class="flex min-w-0 items-center gap-3">
                    <SchoolLogo size="size-10" />
                    <span class="min-w-0">
                        <span
                            class="block truncate text-sm leading-tight font-bold tracking-tight sm:text-base"
                        >
                            {{ SCHOOL.name }}
                        </span>
                        <span
                            class="block text-[11px] font-medium text-muted-foreground sm:text-xs"
                        >
                            {{ SCHOOL.tagline }}
                        </span>
                    </span>
                </Link>

                <nav
                    class="hidden items-center gap-1 text-sm font-medium md:flex"
                >
                    <a
                        href="#galeri"
                        class="rounded-lg px-3 py-2 text-foreground/80 transition hover:bg-muted hover:text-foreground"
                    >
                        Galeri
                    </a>
                    <a
                        href="#kategori"
                        class="rounded-lg px-3 py-2 text-foreground/80 transition hover:bg-muted hover:text-foreground"
                    >
                        Kategori
                    </a>
                    <a
                        href="#lokasi"
                        class="rounded-lg px-3 py-2 text-foreground/80 transition hover:bg-muted hover:text-foreground"
                    >
                        Lokasi
                    </a>
                    <a
                        href="#kontak"
                        class="rounded-lg px-3 py-2 text-foreground/80 transition hover:bg-muted hover:text-foreground"
                    >
                        Kontak
                    </a>
                </nav>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        class="inline-flex size-9 items-center justify-center rounded-lg border border-border/70 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                        :aria-label="
                            isDark
                                ? 'Aktifkan mode terang'
                                : 'Aktifkan mode gelap'
                        "
                        @click="toggleTheme"
                    >
                        <Sun v-if="isDark" class="size-4" />
                        <Moon v-else class="size-4" />
                    </button>

                    <Link
                        :href="isAdmin ? '/dashboard' : '/login'"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border/70 px-3 text-sm font-semibold transition hover:bg-muted"
                    >
                        <span class="hidden sm:inline">{{
                            isAdmin ? 'Dashboard' : 'Admin'
                        }}</span>
                        <ArrowUpRight class="size-4" />
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <!-- Lokasi sekolah -->
        <section
            id="lokasi"
            class="mx-auto w-full max-w-7xl scroll-mt-20 px-4 pt-4 sm:px-6 lg:px-8"
        >
            <div
                class="overflow-hidden rounded-3xl border border-border/70 bg-card shadow-xl shadow-slate-900/10"
            >
                <div
                    class="grid gap-6 p-5 sm:p-6 md:grid-cols-[1fr_1.4fr] md:items-center"
                >
                    <div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                        >
                            <MapPin class="size-3.5" />
                            Lokasi Sekolah
                        </span>
                        <h2
                            class="mt-4 text-2xl leading-tight font-black tracking-tight sm:text-3xl"
                        >
                            Temukan {{ SCHOOL.shortName }}
                        </h2>
                        <p
                            class="mt-2 flex items-start gap-2 text-sm leading-relaxed text-muted-foreground"
                        >
                            <MapPin
                                class="mt-0.5 size-4 shrink-0 text-emerald-500"
                            />
                            <span>{{ SCHOOL.address }}</span>
                        </p>
                        <a
                            :href="MAPS_LINK_URL"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-5 inline-flex h-10 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            Buka di Google Maps
                            <ArrowUpRight class="size-4" />
                        </a>
                    </div>

                    <div
                        class="aspect-[4/3] overflow-hidden rounded-2xl border border-border/70 bg-muted md:aspect-[16/10]"
                    >
                        <iframe
                            :src="MAPS_EMBED_URL"
                            :title="`Peta lokasi ${SCHOOL.name}`"
                            class="size-full border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        />
                    </div>
                </div>
            </div>
        </section>

        <footer
            id="kontak"
            class="mt-20 border-t border-white/10 bg-slate-950 text-slate-300"
        >
            <div
                class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.3fr_1fr_1fr] lg:px-8"
            >
                <div>
                    <div class="flex items-center gap-3">
                        <SchoolLogo size="size-11" />
                        <div>
                            <p class="text-base font-bold text-white">
                                {{ SCHOOL.name }}
                            </p>
                            <p class="text-xs text-slate-400">
                                {{ SCHOOL.tagline }}
                            </p>
                        </div>
                    </div>
                    <p
                        class="mt-5 max-w-sm text-sm leading-relaxed text-slate-400"
                    >
                        Dokumentasi kegiatan, prestasi, dan kebersamaan warga
                        sekolah. Terbuka untuk dilihat siapa saja — beri like
                        dan tinggalkan komentar yang baik.
                    </p>
                </div>

                <div>
                    <h2
                        class="text-xs font-semibold tracking-widest text-slate-500 uppercase"
                    >
                        Hubungi Kami
                    </h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex gap-3">
                            <MapPin
                                class="mt-0.5 size-4 shrink-0 text-emerald-400"
                            />
                            <span>{{ SCHOOL.address }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <Phone class="size-4 shrink-0 text-emerald-400" />
                            <a
                                :href="`tel:${SCHOOL.phone.replace(/[^0-9+]/g, '')}`"
                                class="transition hover:text-white"
                                >{{ SCHOOL.phone }}</a
                            >
                        </li>
                        <li class="flex items-center gap-3">
                            <Mail class="size-4 shrink-0 text-emerald-400" />
                            <a
                                :href="`mailto:${SCHOOL.email}`"
                                class="break-all transition hover:text-white"
                                >{{ SCHOOL.email }}</a
                            >
                        </li>
                    </ul>
                </div>

                <div>
                    <h2
                        class="text-xs font-semibold tracking-widest text-slate-500 uppercase"
                    >
                        Jam Layanan
                    </h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex items-center gap-3">
                            <Clock class="size-4 shrink-0 text-emerald-400" />
                            <span>{{ SCHOOL.hours }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <AtSign class="size-4 shrink-0 text-emerald-400" />
                            <span>{{ SCHOOL.instagram }}</span>
                        </li>
                    </ul>
                    <Link
                        href="/login"
                        class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-white underline decoration-emerald-400 decoration-2 underline-offset-4 transition hover:text-emerald-300"
                    >
                        Login admin sekolah
                    </Link>
                </div>
            </div>

            <div class="border-t border-white/10">
                <div
                    class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8"
                >
                    <p>
                        © {{ new Date().getFullYear() }} {{ SCHOOL.name }}. Hak
                        cipta dilindungi.
                    </p>
                    <p>Dibuat dengan Laravel &amp; Vue.</p>
                </div>
            </div>
        </footer>

        <Toaster position="top-center" rich-colors />
    </div>
</template>
