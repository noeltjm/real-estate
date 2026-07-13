<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const roles = computed(() => page.props.auth?.roles ?? []);
const canManage = computed(() => roles.value.includes('agent') || roles.value.includes('admin'));

const cards = (stats) => [
    { label: 'Total properties', value: stats.total_properties ?? 0, icon: '🏘️', tint: 'from-violet-500 to-purple-500', href: route('properties.index') },
    { label: 'My listings', value: stats.my_listings ?? 0, icon: '🔑', tint: 'from-fuchsia-500 to-pink-500', href: route('properties.mine') },
    { label: 'Available', value: stats.available ?? 0, icon: '✅', tint: 'from-indigo-500 to-violet-500', href: route('properties.index', { status: 'available' }) },
    { label: 'Inquiries', value: stats.inquiries ?? 0, icon: '✉️', tint: 'from-purple-500 to-fuchsia-500', href: route('properties.mine') },
];
</script>

<template>
    <Head title="Dashboard" />
    <PublicLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold text-violet-900">Welcome back, {{ user?.name }} 👋</h2>
                    <p class="text-sm text-violet-500">Here's what's happening across your portfolio.</p>
                </div>
                <Link v-if="canManage" :href="route('properties.create')" class="rounded-xl bg-gradient-to-r from-violet-600 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow hover:opacity-90">
                    ➕ New listing
                </Link>
            </div>
        </template>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <Link
                v-for="c in cards(stats)"
                :key="c.label"
                :href="c.href"
                class="group rounded-2xl border border-violet-100 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-lg hover:shadow-violet-200/50"
            >
                <div class="mb-3 flex items-center justify-between">
                    <div :class="['grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br text-lg text-white', c.tint]">{{ c.icon }}</div>
                    <span class="text-violet-300 transition group-hover:translate-x-0.5 group-hover:text-violet-500">→</span>
                </div>
                <p class="text-3xl font-extrabold text-violet-900">{{ c.value }}</p>
                <p class="text-sm text-violet-500">{{ c.label }}</p>
            </Link>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="relative overflow-hidden rounded-3xl lg:col-span-2">
                <img src="https://images.unsplash.com/photo-1582268611958-ebfd161ef9cf?w=1000&q=60&auto=format" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-r from-violet-800/90 to-fuchsia-700/60"></div>
                <div class="relative p-8">
                    <h3 class="text-xl font-bold text-white">Explore Kerala real estate</h3>
                    <p class="mt-1 max-w-md text-violet-100">Browse villas, apartments and plots from Kochi to the Wayanad hills.</p>
                    <Link :href="route('properties.index')" class="mt-4 inline-block rounded-xl bg-white px-5 py-2 text-sm font-semibold text-violet-700 hover:bg-violet-50">
                        Browse properties →
                    </Link>
                </div>
            </div>
            <div class="rounded-3xl border border-violet-100 bg-white p-6 shadow-sm">
                <h3 class="font-bold text-violet-900">Quick links</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><Link :href="route('properties.index')" class="text-violet-600 hover:underline">All properties</Link></li>
                    <li v-if="canManage"><Link :href="route('properties.mine')" class="text-violet-600 hover:underline">My listings</Link></li>
                    <li v-if="canManage"><Link :href="route('properties.create')" class="text-violet-600 hover:underline">Add a new listing</Link></li>
                    <li><Link :href="route('profile.edit')" class="text-violet-600 hover:underline">Edit profile</Link></li>
                </ul>
            </div>
        </div>
    </PublicLayout>
</template>
