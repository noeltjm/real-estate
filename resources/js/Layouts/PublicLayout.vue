<script setup>
import Logo from '@/Components/Logo.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const roles = computed(() => page.props.auth?.roles ?? []);
const canManage = computed(() => roles.value.includes('agent') || roles.value.includes('admin'));
const isAdmin = computed(() => roles.value.includes('admin'));
const flash = computed(() => page.props.flash?.success ?? null);

const sidebarOpen = ref(false);
const closeSidebar = () => { sidebarOpen.value = false; };

const isActive = (name) => {
    try {
        return route().current(name);
    } catch (e) {
        return false;
    }
};

const navBase = 'flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition';
const navIdle = 'text-violet-100/80 hover:bg-white/10 hover:text-white';
const navOn = 'bg-white/20 text-white shadow-inner';
</script>

<template>
    <div class="min-h-screen bg-violet-50 text-slate-800">
        <!-- Mobile top bar -->
        <div class="flex items-center justify-between border-b border-violet-100 bg-white px-4 py-3 lg:hidden">
            <Link :href="route('properties.index')">
                <Logo tone="dark" />
            </Link>
            <button @click="sidebarOpen = !sidebarOpen" aria-label="Open menu" class="rounded-lg p-2 text-violet-700 hover:bg-violet-100">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
            </button>
        </div>

        <div class="lg:flex">
            <!-- Sidebar -->
            <aside
                :class="sidebarOpen ? 'block' : 'hidden'"
                class="fixed inset-y-0 left-0 z-40 w-72 bg-gradient-to-b from-violet-700 via-purple-700 to-fuchsia-700 p-5 lg:sticky lg:top-0 lg:block lg:h-screen"
            >
                <div class="mb-8 flex items-center justify-between">
                    <Link :href="route('properties.index')" @click="closeSidebar">
                        <Logo tone="light" size="lg" />
                    </Link>
                    <!-- Close button -->
                    <button @click="closeSidebar" class="rounded-lg p-1.5 text-violet-100 hover:bg-white/10 lg:hidden" aria-label="Close menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <p class="mb-2 px-4 text-xs font-semibold uppercase tracking-wider text-violet-200/70">Menu</p>
                <nav class="space-y-1">
                    <Link :href="route('properties.index')" @click="closeSidebar" :class="[navBase, isActive('properties.index') ? navOn : navIdle]">
                        <span>🏠</span> Browse Properties
                    </Link>
                    <Link v-if="user" :href="route('dashboard')" @click="closeSidebar" :class="[navBase, isActive('dashboard') ? navOn : navIdle]">
                        <span>📊</span> Dashboard
                    </Link>
                    <Link v-if="canManage" :href="route('properties.mine')" @click="closeSidebar" :class="[navBase, isActive('properties.mine') ? navOn : navIdle]">
                        <span>📋</span> My Listings
                    </Link>
                    <Link v-if="canManage" :href="route('properties.create')" @click="closeSidebar" :class="[navBase, isActive('properties.create') ? navOn : navIdle]">
                        <span>➕</span> New Listing
                    </Link>
                    <Link v-if="isAdmin" :href="route('analytics.index')" @click="closeSidebar" :class="[navBase, isActive('analytics.index') ? navOn : navIdle]">
                        <span>📈</span> Analytics
                    </Link>
                    <Link v-if="user" :href="route('profile.edit')" @click="closeSidebar" :class="[navBase, isActive('profile.edit') ? navOn : navIdle]">
                        <span>⚙️</span> Profile
                    </Link>
                </nav>

                <!-- Account footer -->
                <div class="absolute inset-x-5 bottom-5">
                    <template v-if="user">
                        <div class="rounded-2xl bg-white/10 p-4 backdrop-blur">
                            <p class="truncate text-sm font-semibold text-white">{{ user.name }}</p>
                            <p class="truncate text-xs text-violet-200">{{ user.email }}</p>
                            <Link :href="route('logout')" method="post" as="button"
                                  class="mt-3 w-full rounded-lg bg-white/20 px-3 py-2 text-sm font-medium text-white hover:bg-white/30">
                                Log out
                            </Link>
                        </div>
                    </template>
                    <template v-else>
                        <div class="space-y-2">
                            <Link :href="route('login')" class="block rounded-lg bg-white/15 px-4 py-2 text-center text-sm font-medium text-white hover:bg-white/25">Log in</Link>
                            <Link :href="route('register')" class="block rounded-lg bg-white px-4 py-2 text-center text-sm font-semibold text-violet-700 hover:bg-violet-50">Create account</Link>
                        </div>
                    </template>
                </div>
            </aside>

            <!-- Backdrop for mobile -->
            <div v-if="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

            <!-- Main content -->
            <div class="min-w-0 flex-1">
                <header v-if="$slots.header" class="border-b border-violet-100 bg-white/70 backdrop-blur">
                    <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                        <slot name="header" />
                    </div>
                </header>

                <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    <div v-if="flash" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ flash }}
                    </div>
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>
