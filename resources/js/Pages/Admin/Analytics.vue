<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    analytics: { type: Object, required: true },
});

const t = computed(() => props.analytics.totals ?? {});
const trend = computed(() => props.analytics.trend ?? []);
const maxHits = computed(() => Math.max(1, ...trend.value.map((d) => d.hits)));

const cards = computed(() => [
    { label: 'Total hits', value: t.value.hits ?? 0, icon: '👁️', tint: 'from-violet-500 to-purple-500' },
    { label: 'Property views', value: t.value.property_views ?? 0, icon: '🏠', tint: 'from-fuchsia-500 to-pink-500' },
    { label: 'Unique visitors', value: t.value.unique_visitors ?? 0, icon: '🧑‍🤝‍🧑', tint: 'from-indigo-500 to-violet-500' },
    { label: 'Hits today', value: t.value.hits_today ?? 0, icon: '⚡', tint: 'from-purple-500 to-fuchsia-500' },
]);

const num = (v) => new Intl.NumberFormat('en-IN').format(v);
</script>

<template>
    <Head title="Analytics" />
    <PublicLayout>
        <template #header>
            <div>
                <h2 class="text-2xl font-extrabold text-violet-900">Analytics</h2>
                <p class="text-sm text-violet-500">Site traffic and property engagement.</p>
            </div>
        </template>

        <!-- Stat cards -->
        <div class="grid grid-cols-2 gap-5 lg:grid-cols-4">
            <div v-for="c in cards" :key="c.label" class="rounded-2xl border border-violet-100 bg-white p-5 shadow-sm">
                <div :class="['mb-3 grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br text-lg text-white', c.tint]">{{ c.icon }}</div>
                <p class="text-3xl font-extrabold text-violet-900">{{ num(c.value) }}</p>
                <p class="text-sm text-violet-500">{{ c.label }}</p>
            </div>
        </div>

        <!-- Trend chart -->
        <div class="mt-8 rounded-2xl border border-violet-100 bg-white p-6 shadow-sm">
            <h3 class="mb-4 font-bold text-violet-900">Hits over the last {{ trend.length }} days</h3>
            <div class="flex h-48 items-end gap-1.5">
                <div v-for="d in trend" :key="d.date" class="group flex flex-1 flex-col items-center justify-end">
                    <span class="mb-1 text-[10px] font-semibold text-violet-600 opacity-0 group-hover:opacity-100">{{ d.hits }}</span>
                    <div
                        class="w-full rounded-t bg-gradient-to-t from-violet-500 to-fuchsia-400 transition hover:from-violet-600 hover:to-fuchsia-500"
                        :style="{ height: Math.round((d.hits / maxHits) * 100) + '%', minHeight: '2px' }"
                        :title="`${d.label}: ${d.hits} hits`"
                    ></div>
                    <span class="mt-1 hidden text-[9px] text-violet-400 sm:block">{{ d.label.split(' ')[0] }}</span>
                </div>
            </div>
        </div>

        <!-- Top properties / pages -->
        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-violet-100 bg-white p-6 shadow-sm">
                <h3 class="mb-4 font-bold text-violet-900">Most viewed properties</h3>
                <ul v-if="analytics.top_properties?.length" class="space-y-3">
                    <li v-for="p in analytics.top_properties" :key="p.id" class="flex items-center justify-between text-sm">
                        <Link :href="route('properties.show', p.id)" class="truncate pr-3 text-violet-700 hover:underline">{{ p.title }}</Link>
                        <span class="shrink-0 rounded-full bg-violet-100 px-2.5 py-0.5 text-xs font-semibold text-violet-700">{{ num(p.views) }} views</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-violet-400">No property views recorded yet.</p>
            </div>

            <div class="rounded-2xl border border-violet-100 bg-white p-6 shadow-sm">
                <h3 class="mb-4 font-bold text-violet-900">Top pages</h3>
                <ul v-if="analytics.top_pages?.length" class="space-y-3">
                    <li v-for="(pg, i) in analytics.top_pages" :key="i" class="flex items-center justify-between text-sm">
                        <span class="truncate pr-3 font-mono text-violet-700">/{{ pg.path }}</span>
                        <span class="shrink-0 rounded-full bg-fuchsia-100 px-2.5 py-0.5 text-xs font-semibold text-fuchsia-700">{{ num(pg.hits) }}</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-violet-400">No hits recorded yet.</p>
            </div>
        </div>
    </PublicLayout>
</template>
