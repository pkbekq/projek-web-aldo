<script setup lang="ts">
import { GraduationCap } from '@lucide/vue';
import { computed } from 'vue';
import { SCHOOL } from '@/lib/school';

withDefaults(
    defineProps<{
        /** Kelas ukuran pembungkus, mis. "size-10" atau "size-11". */
        size?: string;
    }>(),
    { size: 'size-10' },
);

const hasLogo = computed(() => SCHOOL.logo.trim() !== '');
</script>

<template>
    <span
        :class="[
            'flex shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-sky-600 to-emerald-500 text-white shadow-md shadow-sky-600/20',
            size,
        ]"
    >
        <img
            v-if="hasLogo"
            :src="SCHOOL.logo"
            :alt="`Logo ${SCHOOL.name}`"
            class="size-full object-contain"
        />
        <GraduationCap v-else class="size-6" aria-hidden="true" />
    </span>
</template>
