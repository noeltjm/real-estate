<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    properties: { type: Object, required: true },
    isAdminView: { type: Boolean, default: false },
});

const isAdmin = computed(() => (usePage().props.auth?.roles ?? []).includes('admin'));

const toggleFeatured = (id) => {
    router.put(route('properties.feature', id), {}, { preserveScroll: true });
};

const money = (v) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(v);

const statusTint = {
    available: 'bg-emerald-100 text-emerald-700',
    pending: 'bg-amber-100 text-amber-700',
    sold: 'bg-rose-100 text-rose-700',
    rented: 'bg-sky-100 text-sky-700',
};
</script>

<template>
    <Head title="My Listings" />
    <PublicLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold text-violet-900">{{ isAdminView ? 'All Listings' : 'My Listings' }}</h2>
                    <p class="text-sm text-violet-500">{{ isAdminView ? 'Manage and feature any listing.' : 'Properties you manage as an agent.' }}</p>
                </div>
                <Link :href="route('properties.create')" class="rounded-xl bg-gradient-to-r from-violet-600 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow hover:opacity-90">
                    ➕ New listing
                </Link>
            </div>
        </template>

        <div v-if="properties.data.length">
          <!-- Mobile: stacked cards -->
          <div class="space-y-3 sm:hidden">
            <div v-for="p in properties.data" :key="p.id" class="rounded-2xl border border-violet-100 bg-white p-3 shadow-sm">
                <div class="flex gap-3">
                    <img v-if="p.cover_url" :src="p.cover_url" alt="" class="h-16 w-20 shrink-0 rounded-lg object-cover" />
                    <div v-else class="grid h-16 w-20 shrink-0 place-items-center rounded-lg bg-violet-100 text-xs text-violet-400">{{ p.type }}</div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-violet-900">{{ p.title }}</p>
                        <p class="truncate text-xs text-violet-400">{{ p.city }}, {{ p.state }} · {{ (p.images || []).length }} photos</p>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="font-semibold text-violet-700">{{ money(p.price) }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium capitalize" :class="statusTint[p.status] || 'bg-gray-100 text-gray-600'">{{ p.status }}</span>
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex gap-2">
                    <button v-if="isAdmin" @click="toggleFeatured(p.id)"
                            :class="p.is_featured ? 'border-amber-300 bg-amber-100 text-amber-800' : 'border-violet-200 text-violet-700'"
                            class="flex-1 rounded-lg border py-1.5 text-center text-sm">
                        {{ p.is_featured ? '★ Featured' : '☆ Feature' }}
                    </button>
                    <Link :href="route('properties.show', p.id)" class="flex-1 rounded-lg border border-violet-200 py-1.5 text-center text-sm text-violet-700">View</Link>
                    <Link :href="route('properties.edit', p.id)" class="flex-1 rounded-lg bg-violet-600 py-1.5 text-center text-sm text-white">Edit</Link>
                </div>
            </div>
          </div>

          <!-- Desktop: table -->
          <div class="hidden overflow-x-auto rounded-2xl border border-violet-100 bg-white shadow-sm sm:block">
            <table class="min-w-full divide-y divide-violet-100 text-sm">
                <thead class="bg-violet-50 text-left text-violet-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Property</th>
                        <th class="px-4 py-3 font-semibold">Price</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-violet-50">
                    <tr v-for="p in properties.data" :key="p.id" class="hover:bg-violet-50/50">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img v-if="p.cover_url" :src="p.cover_url" alt="" class="h-12 w-16 rounded-lg object-cover" />
                                <div v-else class="grid h-12 w-16 place-items-center rounded-lg bg-violet-100 text-xs text-violet-400">{{ p.type }}</div>
                                <div>
                                    <p class="font-semibold text-violet-900">{{ p.title }}</p>
                                    <p class="text-xs text-violet-400">{{ p.city }}, {{ p.state }} · {{ (p.images || []).length }} photos</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-semibold text-violet-700">{{ money(p.price) }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize" :class="statusTint[p.status] || 'bg-gray-100 text-gray-600'">{{ p.status }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <button v-if="isAdmin" @click="toggleFeatured(p.id)"
                                        :class="p.is_featured ? 'border-amber-300 bg-amber-100 text-amber-800' : 'border-violet-200 text-violet-700 hover:bg-violet-50'"
                                        class="rounded-lg border px-3 py-1" :title="p.is_featured ? 'Unfeature' : 'Feature'">
                                    {{ p.is_featured ? '★ Featured' : '☆ Feature' }}
                                </button>
                                <Link :href="route('properties.show', p.id)" class="rounded-lg border border-violet-200 px-3 py-1 text-violet-700 hover:bg-violet-50">View</Link>
                                <Link :href="route('properties.edit', p.id)" class="rounded-lg bg-violet-600 px-3 py-1 text-white hover:bg-violet-700">Edit</Link>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
          </div>
        </div>
        <div v-else class="rounded-2xl border border-violet-100 bg-white p-10 text-center text-violet-500">
            You have no listings yet.
            <Link :href="route('properties.create')" class="font-semibold text-violet-700 hover:underline">Create your first one →</Link>
        </div>

        <!-- Pagination -->
        <div v-if="properties.meta?.links" class="mt-6 flex flex-wrap gap-1">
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
