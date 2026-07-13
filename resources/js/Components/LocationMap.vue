<script setup>
import { computed } from 'vue';

const props = defineProps({
    // A coordinate string "lat,lng" or a free-text address.
    query: { type: String, default: '' },
    zoom: { type: Number, default: 15 },
    heightClass: { type: String, default: 'h-64' },
});

const hasQuery = computed(() => props.query && props.query.trim() !== '');

// Google Maps embed works without an API key via the classic q= endpoint.
const embedSrc = computed(
    () => `https://maps.google.com/maps?q=${encodeURIComponent(props.query)}&z=${props.zoom}&output=embed`,
);

// Deep link that opens the location in the full Google Maps app/site.
const mapLink = computed(
    () => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(props.query)}`,
);
</script>

<template>
    <div v-if="hasQuery">
        <div :class="heightClass" class="overflow-hidden rounded-2xl ring-1 ring-violet-100">
            <iframe
                :src="embedSrc"
                title="Property location map"
                class="h-full w-full"
                style="border: 0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>
        </div>
        <a :href="mapLink" target="_blank" rel="noopener"
           class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-violet-600 hover:underline">
            📍 Open in Google Maps
        </a>
    </div>
</template>
