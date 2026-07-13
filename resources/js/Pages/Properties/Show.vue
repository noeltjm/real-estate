<script setup>
import ImageGallery from '@/Components/ImageGallery.vue';
import LocationMap from '@/Components/LocationMap.vue';
import VideoPlayer from '@/Components/VideoPlayer.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    property: { type: Object, required: true },
});

const page = usePage();
const data = computed(() => props.property.data ?? props.property);
const gallery = computed(() => {
    const imgs = (data.value.images ?? []).map((i) => i.url);
    if (imgs.length) return imgs;
    return data.value.cover_url ? [data.value.cover_url] : [];
});

// Use precise coordinates if set, otherwise fall back to the address.
const mapQuery = computed(() => {
    const d = data.value;
    if (d.latitude && d.longitude) return `${d.latitude},${d.longitude}`;
    return [d.address, d.city, d.state, d.zip].filter(Boolean).join(', ');
});
const user = computed(() => page.props.auth?.user ?? null);
const roles = computed(() => page.props.auth?.roles ?? []);
const canEdit = computed(() =>
    roles.value.includes('admin') || (user.value && data.value.agent && user.value.id === data.value.agent.id),
);

const money = (v) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(v);

const inquiry = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
    phone: '',
    message: '',
});

const submitInquiry = () => {
    inquiry.post(route('properties.inquiries.store', data.value.id), {
        preserveScroll: true,
        onSuccess: () => inquiry.reset('message'),
    });
};
</script>

<template>
    <Head :title="data.title" />
    <PublicLayout>
        <div class="mb-4 flex items-center justify-between">
            <Link :href="route('properties.index')" class="text-sm text-violet-600">&larr; Back to listings</Link>
            <div v-if="canEdit" class="flex gap-2">
                <Link :href="route('properties.edit', data.id)" class="rounded border px-3 py-1.5 text-sm">Edit</Link>
                <Link
                    :href="route('properties.destroy', data.id)"
                    method="delete"
                    as="button"
                    class="rounded border border-red-200 px-3 py-1.5 text-sm text-red-600"
                >Delete</Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <ImageGallery :images="gallery" :alt="data.title" />
                <div class="mt-6">
                    <div class="flex items-center justify-between">
                        <h1 class="text-2xl font-bold">{{ data.title }}</h1>
                        <span class="text-2xl font-bold text-violet-600">{{ money(data.price) }}</span>
                    </div>
                    <p class="text-gray-600">{{ data.address }}, {{ data.city }}, {{ data.state }} {{ data.zip }}</p>
                    <div class="mt-4 flex gap-6 text-sm text-gray-700">
                        <span>{{ data.bedrooms }} beds</span>
                        <span>{{ data.bathrooms }} baths</span>
                        <span>{{ data.area_sqft }} sqft</span>
                        <span class="capitalize">{{ data.status }}</span>
                    </div>
                    <p class="mt-6 whitespace-pre-line text-gray-700">{{ data.description }}</p>
                </div>

                <!-- Videos -->
                <div v-if="(data.videos ?? []).length" class="mt-8">
                    <h2 class="mb-3 text-lg font-bold text-violet-900">Videos</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <VideoPlayer v-for="v in data.videos" :key="v.id" :video="v" />
                    </div>
                </div>

                <!-- Location -->
                <div v-if="mapQuery" class="mt-8">
                    <h2 class="mb-3 text-lg font-bold text-violet-900">Location</h2>
                    <LocationMap :query="mapQuery" height-class="h-72 sm:h-80" />
                </div>
            </div>

            <aside class="space-y-6">
                <div v-if="data.agent" class="rounded-lg border bg-white p-4">
                    <h3 class="font-semibold">Listing agent</h3>
                    <p class="mt-1 text-sm">{{ data.agent.name }}</p>
                    <p class="text-sm text-gray-500">{{ data.agent.email }}</p>
                    <p v-if="data.agent.phone" class="text-sm text-gray-500">{{ data.agent.phone }}</p>
                </div>

                <form @submit.prevent="submitInquiry" class="space-y-3 rounded-lg border bg-white p-4">
                    <h3 class="font-semibold">Request info</h3>
                    <input v-model="inquiry.name" placeholder="Your name" aria-label="Your name" class="w-full rounded border-gray-300 text-sm" />
                    <p v-if="inquiry.errors.name" class="text-xs text-red-600">{{ inquiry.errors.name }}</p>
                    <input v-model="inquiry.email" type="email" placeholder="Email" aria-label="Email address" class="w-full rounded border-gray-300 text-sm" />
                    <p v-if="inquiry.errors.email" class="text-xs text-red-600">{{ inquiry.errors.email }}</p>
                    <input v-model="inquiry.phone" placeholder="Phone (optional)" aria-label="Phone number (optional)" class="w-full rounded border-gray-300 text-sm" />
                    <textarea v-model="inquiry.message" rows="3" placeholder="I'm interested in this property…" aria-label="Message" class="w-full rounded border-gray-300 text-sm"></textarea>
                    <p v-if="inquiry.errors.message" class="text-xs text-red-600">{{ inquiry.errors.message }}</p>
                    <button :disabled="inquiry.processing" class="w-full rounded bg-violet-600 px-4 py-2 text-sm text-white disabled:opacity-50">
                        Send inquiry
                    </button>
                </form>
            </aside>
        </div>
    </PublicLayout>
</template>
