<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { resolveVideo } from '@/lib/video';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref } from 'vue';

const props = defineProps({
    properties: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const canManage = computed(() => {
    const roles = page.props.auth?.roles ?? [];
    return roles.includes('agent') || roles.includes('admin');
});

const form = reactive({
    city: props.filters.city ?? '',
    type: props.filters.type ?? '',
    listing_type: props.filters.listing_type ?? '',
    bedrooms: props.filters.bedrooms ?? '',
});

const money = (v) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(v);

// Video preview on cards: hover on desktop, in-view autoplay on touch devices.
const hoverId = ref(null);
const isTouch = ref(false);
onMounted(() => {
    isTouch.value = window.matchMedia?.('(hover: none)').matches ?? false;
});

const firstVideo = (p) => (p.videos && p.videos.length ? p.videos[0] : null);
const preview = (p) => {
    const v = firstVideo(p);
    return v ? resolveVideo(v, { autoplay: true }) : null;
};

// What (if anything) to show in the card media area.
const cardPreview = (p) => {
    const pv = preview(p);
    if (!pv) return null;
    // Desktop: show on hover (any type). Touch: autoplay native videos in-view
    // (autoplaying provider iframes on mobile is unreliable/heavy, so skip those).
    if (hoverId.value === p.id) return pv;
    if (isTouch.value && pv.type === 'video') return pv;
    return null;
};

const applyFilters = () => {
    const query = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== '' && v !== null));
    router.get(route('properties.index'), query, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Properties" />
    <PublicLayout>
        <div class="relative mb-8 overflow-hidden rounded-3xl">
            <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200&q=60&auto=format" alt="" fetchpriority="high" decoding="async" class="absolute inset-0 h-full w-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-violet-800/90 via-purple-700/80 to-fuchsia-600/60"></div>
            <div class="relative flex flex-col gap-4 px-8 py-12 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-widest text-violet-200">Kerala · God's Own Country</p>
                    <h1 class="mt-1 text-3xl font-extrabold text-white sm:text-4xl">Find your perfect home or plot</h1>
                    <p class="mt-2 max-w-lg text-violet-100">Villas, apartments and land across Kochi, Trivandrum, Munnar, Wayanad and more.</p>
                </div>
                <Link v-if="canManage" :href="route('properties.create')" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-violet-700 shadow-lg hover:bg-violet-50">
                    ➕ New listing
                </Link>
            </div>
        </div>

        <form @submit.prevent="applyFilters" aria-label="Filter properties" class="mb-8 grid grid-cols-2 gap-3 rounded-2xl border border-violet-100 bg-white p-4 shadow-sm sm:grid-cols-5">
            <input v-model="form.city" placeholder="City" aria-label="City" class="rounded-lg border-violet-200 text-sm focus:border-violet-500 focus:ring-violet-500" />
            <select v-model="form.type" aria-label="Property type" class="rounded-lg border-violet-200 text-sm focus:border-violet-500 focus:ring-violet-500">
                <option value="">Any type</option>
                <option v-for="t in ['house','apartment','condo','land','commercial']" :key="t" :value="t">{{ t }}</option>
            </select>
            <select v-model="form.listing_type" aria-label="Listing type" class="rounded-lg border-violet-200 text-sm focus:border-violet-500 focus:ring-violet-500">
                <option value="">Sale or rent</option>
                <option value="sale">For sale</option>
                <option value="rent">For rent</option>
            </select>
            <input v-model="form.bedrooms" type="number" min="0" placeholder="Min beds" aria-label="Minimum bedrooms" class="rounded-lg border-violet-200 text-sm focus:border-violet-500 focus:ring-violet-500" />
            <button class="rounded-lg bg-gradient-to-r from-violet-600 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Search</button>
        </form>

        <div v-if="properties.data.length" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="property in properties.data"
                :key="property.id"
                :href="route('properties.show', property.id)"
                class="group block overflow-hidden rounded-2xl border border-violet-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl hover:shadow-violet-200/50"
                @mouseenter="hoverId = property.id"
                @mouseleave="hoverId = null"
            >
                <div class="relative h-40 bg-gray-900">
                    <!-- Video preview: hover (desktop) or in-view (touch) -->
                    <template v-if="cardPreview(property)">
                        <video
                            v-if="cardPreview(property).type === 'video'"
                            :src="cardPreview(property).src"
                            :poster="property.cover_url"
                            autoplay muted loop playsinline
                            class="h-full w-full object-cover"
                        ></video>
                        <iframe
                            v-else-if="cardPreview(property).type === 'iframe'"
                            :src="cardPreview(property).src"
                            class="pointer-events-none h-full w-full"
                            frameborder="0"
                            allow="autoplay; encrypted-media"
                        ></iframe>
                        <img v-else :src="property.cover_url" :alt="property.title" class="h-full w-full object-cover" />
                    </template>

                    <!-- Default cover -->
                    <template v-else>
                        <img
                            v-if="property.cover_url"
                            :src="property.cover_url"
                            :alt="property.title"
                            loading="lazy"
                            class="h-full w-full object-cover"
                        />
                        <div v-else class="flex h-full items-center justify-center text-violet-300">
                            <span class="text-sm uppercase tracking-wide">{{ property.type }}</span>
                        </div>
                    </template>

                    <span class="absolute left-2 top-2 rounded bg-black/60 px-2 py-0.5 text-xs uppercase text-white">
                        {{ property.type }}
                    </span>
                    <span v-if="firstVideo(property)" class="absolute right-2 top-2 flex items-center gap-1 rounded-full bg-violet-600/90 px-2 py-0.5 text-xs font-medium text-white">
                        ▶ Video
                    </span>
                    <span v-if="property.is_featured" class="absolute bottom-2 left-2 flex items-center gap-1 rounded-full bg-amber-400/95 px-2 py-0.5 text-xs font-semibold text-amber-900">
                        ⭐ Featured
                    </span>
                </div>
                <div class="p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-bold text-violet-700">{{ money(property.price) }}</span>
                        <span class="rounded bg-gray-100 px-2 py-0.5 text-xs capitalize">{{ property.listing_type }}</span>
                    </div>
                    <h2 class="mt-1 truncate font-semibold">{{ property.title }}</h2>
                    <p class="text-sm text-gray-500">{{ property.city }}, {{ property.state }}</p>
                    <p class="mt-2 text-xs text-gray-500">
                        {{ property.bedrooms }} bd · {{ property.bathrooms }} ba · {{ property.area_sqft }} sqft
                    </p>
                </div>
            </Link>
        </div>
        <p v-else class="rounded border bg-white p-8 text-center text-gray-500">No properties match your search.</p>

        <div v-if="properties.meta?.links" class="mt-8 flex flex-wrap gap-1">
            <Link
                v-for="link in properties.meta.links"
                :key="link.label"
                :href="link.url ?? '#'"
                v-html="link.label"
                class="rounded-lg border border-violet-200 bg-white px-3 py-1 text-sm"
                :class="{ 'bg-violet-600 text-white': link.active, 'pointer-events-none text-gray-500': !link.url }"
            />
        </div>
    </PublicLayout>
</template>
