<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PropertyForm from './Partials/PropertyForm.vue';

const props = defineProps({
    property: { type: Object, required: true },
});

const data = computed(() => props.property.data ?? props.property);

const form = useForm({
    title: data.value.title,
    description: data.value.description,
    image_url: data.value.image_url,
    images: [],
    videos: [],
    video_links: [],
    type: data.value.type,
    listing_type: data.value.listing_type,
    status: data.value.status,
    is_featured: data.value.is_featured ?? false,
    price: data.value.price,
    address: data.value.address,
    city: data.value.city,
    state: data.value.state,
    zip: data.value.zip,
    bedrooms: data.value.bedrooms,
    bathrooms: data.value.bathrooms,
    area_sqft: data.value.area_sqft,
    latitude: data.value.latitude,
    longitude: data.value.longitude,
});

// Multipart uploads must be POSTed; Laravel routes it to PUT via _method.
const submit = () =>
    form
        .transform((d) => ({ ...d, _method: 'put' }))
        .post(route('properties.update', data.value.id), { forceFormData: true });
</script>

<template>
    <Head title="Edit listing" />
    <PublicLayout>
        <h1 class="mb-6 text-2xl font-bold">Edit listing</h1>
        <PropertyForm :form="form" :property-id="data.id" :existing-images="data.images ?? []" :existing-videos="data.videos ?? []" submit-label="Save changes" @submit="submit" />
    </PublicLayout>
</template>
