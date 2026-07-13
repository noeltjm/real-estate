<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import PropertyForm from './Partials/PropertyForm.vue';

const form = useForm({
    title: '',
    description: '',
    image_url: '',
    images: [],
    videos: [],
    video_links: [],
    type: 'house',
    listing_type: 'sale',
    status: 'available',
    is_featured: false,
    price: '',
    address: '',
    city: '',
    state: '',
    zip: '',
    bedrooms: 0,
    bathrooms: 1,
    area_sqft: 0,
    latitude: null,
    longitude: null,
});

const submit = () => form.post(route('properties.store'), { forceFormData: true });
</script>

<template>
    <Head title="New listing" />
    <PublicLayout>
        <h1 class="mb-6 text-2xl font-bold">New listing</h1>
        <PropertyForm :form="form" submit-label="Create listing" @submit="submit" />
    </PublicLayout>
</template>
