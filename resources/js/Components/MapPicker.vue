<script setup>
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

// Fix Leaflet's default marker asset paths under a bundler.
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const props = defineProps({
    latitude: { type: [Number, String], default: null },
    longitude: { type: [Number, String], default: null },
});

const emit = defineEmits(['change']);

const KERALA_CENTER = [10.4, 76.2];
const mapEl = ref(null);
const search = ref('');
const searching = ref(false);

let map = null;
let marker = null;

const setMarker = (lat, lng, recenter = false) => {
    if (marker) {
        marker.setLatLng([lat, lng]);
    } else {
        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', () => {
            const p = marker.getLatLng();
            emit('change', { lat: round(p.lat), lng: round(p.lng) });
        });
    }
    if (recenter) map.setView([lat, lng], Math.max(map.getZoom(), 14));
};

const round = (n) => Math.round(n * 1e6) / 1e6;

const geocode = async () => {
    if (!search.value.trim()) return;
    searching.value = true;
    try {
        const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(search.value)}`;
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (data[0]) {
            const lat = round(parseFloat(data[0].lat));
            const lng = round(parseFloat(data[0].lon));
            setMarker(lat, lng, true);
            emit('change', { lat, lng });
        }
    } catch (e) {
        // ignore network/geocoding errors
    } finally {
        searching.value = false;
    }
};

onMounted(() => {
    const hasInitial = props.latitude && props.longitude;
    const center = hasInitial ? [Number(props.latitude), Number(props.longitude)] : KERALA_CENTER;

    map = L.map(mapEl.value).setView(center, hasInitial ? 14 : 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    if (hasInitial) setMarker(center[0], center[1]);

    map.on('click', (e) => {
        const lat = round(e.latlng.lat);
        const lng = round(e.latlng.lng);
        setMarker(lat, lng);
        emit('change', { lat, lng });
    });
});

// Keep the pin in sync if lat/lng are edited elsewhere (e.g. manual inputs).
watch(
    () => [props.latitude, props.longitude],
    ([lat, lng]) => {
        if (map && lat && lng && (!marker || marker.getLatLng().lat !== Number(lat) || marker.getLatLng().lng !== Number(lng))) {
            setMarker(Number(lat), Number(lng));
        }
    },
);

onBeforeUnmount(() => {
    if (map) map.remove();
});
</script>

<template>
    <div>
        <div class="mb-2 flex gap-2">
            <input
                v-model="search"
                type="text"
                placeholder="Search a place or address…"
                aria-label="Search for a location"
                class="w-full rounded-lg border-violet-200 text-sm focus:border-violet-500 focus:ring-violet-500"
                @keydown.enter.prevent="geocode"
            />
            <button type="button" @click="geocode" :disabled="searching"
                    class="rounded-lg bg-violet-600 px-4 text-sm font-medium text-white hover:bg-violet-700 disabled:opacity-50">
                {{ searching ? '…' : 'Search' }}
            </button>
        </div>
        <div ref="mapEl" class="h-72 w-full rounded-2xl ring-1 ring-violet-100"></div>
        <p class="mt-1 text-xs text-violet-500">Click on the map or drag the pin to set the exact location.</p>
    </div>
</template>
