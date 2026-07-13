<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    images: { type: Array, default: () => [] },
    alt: { type: String, default: '' },
});

const current = ref(0);
const hasImages = computed(() => props.images.length > 0);

const go = (i) => {
    const n = props.images.length;
    if (n === 0) return;
    current.value = (i + n) % n;
};
const next = () => go(current.value + 1);
const prev = () => go(current.value - 1);
</script>

<template>
    <div>
        <!-- Main image -->
        <div class="group relative h-64 overflow-hidden rounded-2xl bg-violet-100 sm:h-96">
            <template v-if="hasImages">
                <img :src="images[current]" :alt="alt" class="h-full w-full object-cover transition" />

                <template v-if="images.length > 1">
                    <button @click="prev" aria-label="Previous"
                            class="absolute left-3 top-1/2 -translate-y-1/2 rounded-full bg-white/80 p-2 text-violet-700 shadow hover:bg-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <button @click="next" aria-label="Next"
                            class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full bg-white/80 p-2 text-violet-700 shadow hover:bg-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </button>
                    <span class="absolute bottom-3 right-3 rounded-full bg-black/60 px-2.5 py-1 text-xs text-white">
                        {{ current + 1 }} / {{ images.length }}
                    </span>
                </template>
            </template>
            <div v-else class="flex h-full items-center justify-center text-violet-400">No images</div>
        </div>

        <!-- Thumbnail scroller -->
        <div v-if="images.length > 1" class="mt-3 flex gap-3 overflow-x-auto pb-2">
            <button
                v-for="(img, i) in images"
                :key="i"
                @click="go(i)"
                class="h-20 w-28 flex-shrink-0 overflow-hidden rounded-xl border-2 transition"
                :class="i === current ? 'border-violet-600' : 'border-transparent opacity-70 hover:opacity-100'"
            >
                <img :src="img" :alt="`${alt} thumbnail ${i + 1}`" class="h-full w-full object-cover" />
            </button>
        </div>
    </div>
</template>
