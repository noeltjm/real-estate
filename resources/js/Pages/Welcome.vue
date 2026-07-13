<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: { type: Boolean },
    canRegister: { type: Boolean },
    laravelVersion: { type: String, required: true },
    phpVersion: { type: String, required: true },
});

const features = [
    { icon: '🏡', title: 'Homes & villas', text: 'Move-in ready houses, apartments and condos across Kerala.' },
    { icon: '🌴', title: 'Plots & land', text: 'Residential plots, garden land and riverside parcels.' },
    { icon: '🤝', title: 'Trusted agents', text: 'Connect directly with verified listing agents.' },
    { icon: '✉️', title: 'Easy inquiries', text: 'Send an inquiry and get a callback in minutes.' },
];

const places = ['Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Munnar', 'Wayanad', 'Thrissur', 'Alappuzha'];
</script>

<template>
    <Head title="EstateHub — Kerala Real Estate" />
    <PublicLayout>
        <!-- Hero -->
        <section class="relative overflow-hidden rounded-3xl">
            <img src="https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=1200&q=60&auto=format" alt="" fetchpriority="high" decoding="async" class="absolute inset-0 h-full w-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-br from-violet-900/95 via-purple-800/85 to-fuchsia-700/70"></div>
            <div class="relative px-8 py-20 sm:px-14 sm:py-28">
                <span class="inline-block rounded-full bg-white/15 px-4 py-1 text-xs font-semibold uppercase tracking-widest text-violet-100">Kerala · God's Own Country</span>
                <h1 class="mt-5 max-w-2xl text-4xl font-extrabold leading-tight text-white sm:text-6xl">
                    Your dream home & plot, in lavender clarity.
                </h1>
                <p class="mt-4 max-w-xl text-lg text-violet-100">
                    Discover handpicked villas, apartments and land across Kerala — beautifully presented, easy to inquire.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link :href="route('properties.index')" class="rounded-xl bg-white px-6 py-3 text-sm font-semibold text-violet-700 shadow-lg hover:bg-violet-50">
                        Browse properties
                    </Link>
                    <Link v-if="canRegister" :href="route('register')" class="rounded-xl border border-white/40 px-6 py-3 text-sm font-semibold text-white hover:bg-white/10">
                        Become an agent
                    </Link>
                </div>
            </div>
        </section>

        <!-- Popular places -->
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium text-violet-500">Popular:</span>
            <Link v-for="p in places" :key="p" :href="route('properties.index', { city: p })"
                  class="rounded-full border border-violet-200 bg-white px-3 py-1 text-sm text-violet-700 hover:bg-violet-100">
                {{ p }}
            </Link>
        </div>

        <!-- Features -->
        <section class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="f in features" :key="f.title" class="rounded-2xl border border-violet-100 bg-white p-6 shadow-sm transition hover:shadow-lg hover:shadow-violet-200/50">
                <div class="mb-3 grid h-12 w-12 place-items-center rounded-xl bg-gradient-to-br from-violet-100 to-fuchsia-100 text-2xl">{{ f.icon }}</div>
                <h3 class="font-bold text-violet-900">{{ f.title }}</h3>
                <p class="mt-1 text-sm text-violet-500">{{ f.text }}</p>
            </div>
        </section>

        <!-- CTA -->
        <section class="mt-12 overflow-hidden rounded-3xl bg-gradient-to-r from-violet-600 to-fuchsia-600 p-10 text-center">
            <h2 class="text-2xl font-extrabold text-white sm:text-3xl">Ready to find your place in Kerala?</h2>
            <p class="mx-auto mt-2 max-w-lg text-violet-100">Browse listings now, or create an account to list your own property.</p>
            <Link :href="route('properties.index')" class="mt-6 inline-block rounded-xl bg-white px-6 py-3 text-sm font-semibold text-violet-700 hover:bg-violet-50">
                Explore listings
            </Link>
        </section>

        <p class="mt-10 text-center text-xs text-violet-400">EstateHub · Laravel v{{ laravelVersion }} · PHP v{{ phpVersion }}</p>
    </PublicLayout>
</template>
