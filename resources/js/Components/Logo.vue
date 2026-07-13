<script setup>
import { computed } from 'vue';

const props = defineProps({
    showText: { type: Boolean, default: true },
    tone: { type: String, default: 'light' }, // 'light' on dark bg, 'dark' on light bg
    size: { type: String, default: 'md' },     // 'md' | 'lg'
});

const badge = computed(() => (props.size === 'lg' ? 'h-12 w-12' : 'h-10 w-10'));
const glyph = computed(() => (props.size === 'lg' ? 'h-7 w-7' : 'h-6 w-6'));
const textCls = computed(() => [
    props.size === 'lg' ? 'text-2xl' : 'text-xl',
    props.tone === 'light' ? 'text-white' : 'text-violet-800',
]);
const accent = computed(() => (props.tone === 'light' ? 'text-fuchsia-300' : 'text-fuchsia-500'));
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <span :class="badge" class="grid place-items-center rounded-xl bg-gradient-to-br from-violet-500 to-fuchsia-500 shadow-lg shadow-violet-500/30">
            <svg :class="glyph" viewBox="0 0 24 24" fill="none" class="text-white">
                <path d="M3 11.5 12 4l9 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M5 10v9.5a.5.5 0 0 0 .5.5H18.5a.5.5 0 0 0 .5-.5V10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M10 20v-5h4v5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </span>
        <span v-if="showText" :class="textCls" class="font-extrabold tracking-tight">
            Estate<span :class="accent">Hub</span>
        </span>
    </span>
</template>
