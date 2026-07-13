<script setup>
import { resolveVideo } from '@/lib/video';
import { computed } from 'vue';

const props = defineProps({
    video: { type: Object, required: true }, // { kind: 'file'|'link', src }
});

const resolved = computed(() => resolveVideo(props.video));
</script>

<template>
    <div class="overflow-hidden rounded-xl bg-black">
        <div class="aspect-video w-full">
            <iframe
                v-if="resolved.type === 'iframe'"
                :src="resolved.src"
                title="Property video"
                class="h-full w-full"
                frameborder="0"
                scrolling="no"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; fullscreen; gyroscope; picture-in-picture; web-share"
                allowfullscreen="true"
                webkitallowfullscreen="true"
                mozallowfullscreen="true"
            ></iframe>
            <a
                v-else-if="resolved.type === 'link'"
                :href="resolved.src"
                target="_blank"
                rel="noopener"
                class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-violet-700 to-fuchsia-700 text-white hover:opacity-90"
            >
                <span class="text-3xl">▶</span>
                <span class="text-sm font-medium">Watch video</span>
            </a>
            <video v-else :src="resolved.src" controls playsinline preload="metadata" class="h-full w-full bg-black"></video>
        </div>
    </div>
</template>
