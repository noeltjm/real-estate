<script setup>
import Logo from '@/Components/Logo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <!-- Property background -->
        <img
            src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200&q=60&auto=format"
            alt=""
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 h-full w-full object-cover"
        />
        <div class="absolute inset-0 bg-gradient-to-br from-violet-900/90 via-purple-800/85 to-fuchsia-800/80"></div>

        <!-- Card -->
        <div class="relative w-full sm:max-w-md">
            <Link href="/" class="mb-6 flex justify-center">
                <Logo tone="light" size="lg" />
            </Link>

            <div class="overflow-hidden rounded-2xl border border-white/20 bg-white/95 px-6 py-8 shadow-2xl backdrop-blur sm:px-8">
                <slot />
            </div>

            <p class="mt-6 text-center text-xs text-violet-200">EstateHub · Kerala Real Estate</p>
        </div>
    </div>
</template>
