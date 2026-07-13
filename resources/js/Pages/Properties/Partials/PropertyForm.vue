<script setup>
import MapPicker from '@/Components/MapPicker.vue';
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const isAdmin = computed(() => (usePage().props.auth?.roles ?? []).includes('admin'));

const props = defineProps({
    form: { type: Object, required: true },
    submitLabel: { type: String, default: 'Save' },
    propertyId: { type: [Number, String], default: null },
    existingImages: { type: Array, default: () => [] },
    existingVideos: { type: Array, default: () => [] },
});

const emit = defineEmits(['submit']);

const field = 'w-full rounded border-gray-300 text-sm';

const previews = ref([]);

const onFiles = (event) => {
    const files = Array.from(event.target.files ?? []);
    props.form.images = files;
    previews.value.forEach((url) => URL.revokeObjectURL(url));
    previews.value = files.map((f) => URL.createObjectURL(f));
};

const imageError = computed(() => props.form.errors.images || props.form.errors['images.0']);

const onMapPick = ({ lat, lng }) => {
    props.form.latitude = lat;
    props.form.longitude = lng;
};

// ---- Existing image management (reorder / delete) ----
const items = ref([...props.existingImages]);
watch(() => props.existingImages, (v) => { items.value = [...v]; });

const persistOrder = () => {
    if (!props.propertyId) return;
    router.put(route('properties.images.reorder', props.propertyId),
        { order: items.value.map((i) => i.id) },
        { preserveScroll: true, preserveState: true });
};

const move = (index, delta) => {
    const target = index + delta;
    if (target < 0 || target >= items.value.length) return;
    const arr = items.value;
    [arr[index], arr[target]] = [arr[target], arr[index]];
    persistOrder();
};

// ---- Drag-and-drop reordering ----
const dragIndex = ref(null);
const overIndex = ref(null);

const onDragStart = (i) => { dragIndex.value = i; };
const onDragEnter = (i) => { overIndex.value = i; };

const onDrop = (i) => {
    const from = dragIndex.value;
    dragIndex.value = null;
    overIndex.value = null;
    if (from === null || from === i) return;
    const arr = items.value;
    const [moved] = arr.splice(from, 1);
    arr.splice(i, 0, moved);
    persistOrder();
};

const onDragEnd = () => { dragIndex.value = null; overIndex.value = null; };

const removeImage = (id) => {
    if (!props.propertyId) return;
    router.delete(route('properties.images.destroy', [props.propertyId, id]), { preserveScroll: true });
};

// ---- Videos: uploads + external links ----
const videoCount = ref(0);
const onVideoFiles = (event) => {
    const files = Array.from(event.target.files ?? []);
    props.form.videos = files;
    videoCount.value = files.length;
};

if (!Array.isArray(props.form.video_links)) props.form.video_links = [];
const addLink = () => props.form.video_links.push('');
const removeLink = (i) => props.form.video_links.splice(i, 1);

const removeVideo = (id) => {
    if (!props.propertyId) return;
    router.delete(route('properties.videos.destroy', [props.propertyId, id]), { preserveScroll: true });
};
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-6 rounded-2xl border border-violet-100 bg-white p-6 shadow-sm">
        <div>
            <label class="block text-sm font-medium">Title</label>
            <input v-model="form.title" :class="field" />
            <p v-if="form.errors.title" class="text-xs text-red-600">{{ form.errors.title }}</p>
        </div>

        <div>
            <label class="block text-sm font-medium">Description</label>
            <textarea v-model="form.description" rows="4" :class="field"></textarea>
        </div>

        <!-- Image uploads -->
        <div>
            <label class="block text-sm font-medium">Photos</label>

            <!-- Existing images: drag to reorder + delete (edit) -->
            <div v-if="items.length" class="mt-2 mb-4">
                <p class="mb-2 text-xs text-violet-500">Drag photos to reorder (or use the arrows) · the first image is the cover.</p>
                <div class="flex flex-wrap gap-3">
                    <div
                        v-for="(img, i) in items"
                        :key="img.id"
                        draggable="true"
                        @dragstart="onDragStart(i)"
                        @dragenter.prevent="onDragEnter(i)"
                        @dragover.prevent
                        @drop="onDrop(i)"
                        @dragend="onDragEnd"
                        class="relative cursor-grab rounded-lg transition active:cursor-grabbing"
                        :class="{
                            'opacity-40': dragIndex === i,
                            'ring-2 ring-violet-500 ring-offset-2': overIndex === i && dragIndex !== i,
                        }"
                    >
                        <img :src="img.url" alt="" draggable="false" class="h-24 w-32 rounded-lg object-cover ring-1 ring-violet-100" />
                        <span v-if="i === 0" class="absolute left-1 top-1 rounded bg-violet-700 px-1.5 py-0.5 text-[10px] font-semibold text-white">Cover</span>
                        <!-- delete -->
                        <button type="button" @click="removeImage(img.id)" title="Remove" aria-label="Remove image"
                                class="absolute -right-2 -top-2 grid h-6 w-6 place-items-center rounded-full bg-red-500 text-xs text-white shadow hover:bg-red-600">✕</button>
                        <!-- reorder fallback (handy on touch devices) -->
                        <div class="absolute inset-x-1 bottom-1 flex justify-between">
                            <button type="button" @click="move(i, -1)" :disabled="i === 0" aria-label="Move image earlier"
                                    class="grid h-6 w-6 place-items-center rounded bg-white/90 text-violet-700 shadow disabled:opacity-30">←</button>
                            <button type="button" @click="move(i, 1)" :disabled="i === items.length - 1" aria-label="Move image later"
                                    class="grid h-6 w-6 place-items-center rounded bg-white/90 text-violet-700 shadow disabled:opacity-30">→</button>
                        </div>
                    </div>
                </div>
            </div>

            <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-violet-200 bg-violet-50 px-4 py-6 text-center hover:bg-violet-100">
                <span class="text-2xl">📷</span>
                <span class="mt-1 text-sm font-medium text-violet-700">Click to upload images</span>
                <span class="text-xs text-violet-400">JPG, PNG or WEBP · up to 12 files · 5MB each</span>
                <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFiles" />
            </label>
            <p v-if="imageError" class="mt-1 text-xs text-red-600">{{ imageError }}</p>

            <!-- New upload previews -->
            <div v-if="previews.length" class="mt-3 flex flex-wrap gap-2">
                <img v-for="(url, i) in previews" :key="i" :src="url" alt="preview" class="h-20 w-28 rounded-lg object-cover ring-2 ring-violet-300" />
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium">Cover image URL <span class="text-gray-500">(optional, used if no photos uploaded)</span></label>
            <input v-model="form.image_url" type="url" placeholder="https://…" :class="field" />
            <p v-if="form.errors.image_url" class="text-xs text-red-600">{{ form.errors.image_url }}</p>
        </div>

        <!-- Videos -->
        <div>
            <label class="block text-sm font-medium">Videos</label>

            <!-- Existing videos (edit) -->
            <div v-if="existingVideos.length" class="mt-2 mb-3 flex flex-wrap gap-2">
                <span v-for="v in existingVideos" :key="v.id"
                      class="inline-flex items-center gap-2 rounded-lg bg-violet-50 px-3 py-1.5 text-xs text-violet-700 ring-1 ring-violet-100">
                    <span>{{ v.kind === 'file' ? '🎬 Uploaded video' : '🔗 Video link' }}</span>
                    <button type="button" @click="removeVideo(v.id)" aria-label="Remove video" class="text-red-500 hover:text-red-700">✕</button>
                </span>
            </div>

            <!-- Upload video files -->
            <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-violet-200 bg-violet-50 px-4 py-5 text-center hover:bg-violet-100">
                <span class="text-2xl">🎥</span>
                <span class="mt-1 text-sm font-medium text-violet-700">{{ videoCount ? `${videoCount} video(s) selected` : 'Click to upload videos' }}</span>
                <span class="text-xs text-violet-400">MP4, WEBM or MOV · up to 5 files · 64MB each</span>
                <input type="file" multiple accept="video/mp4,video/webm,video/quicktime" class="hidden" @change="onVideoFiles" />
            </label>
            <p v-if="form.errors.videos || form.errors['videos.0']" class="mt-1 text-xs text-red-600">{{ form.errors.videos || form.errors['videos.0'] }}</p>

            <!-- External video links -->
            <div class="mt-3 space-y-2">
                <p class="text-xs text-violet-500">Or paste video links (YouTube, Vimeo, or a direct video URL):</p>
                <div v-for="(link, i) in form.video_links" :key="i" class="flex gap-2">
                    <input v-model="form.video_links[i]" type="url" placeholder="https://youtube.com/watch?v=…" :class="field" />
                    <button type="button" @click="removeLink(i)" aria-label="Remove video link" class="rounded-lg border border-violet-200 px-3 text-violet-600 hover:bg-violet-50">✕</button>
                </div>
                <button type="button" @click="addLink" class="rounded-lg border border-violet-200 px-3 py-1.5 text-sm text-violet-700 hover:bg-violet-50">+ Add video link</button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-sm font-medium">Type</label>
                <select v-model="form.type" :class="field">
                    <option v-for="t in ['house','apartment','condo','land','commercial']" :key="t" :value="t">{{ t }}</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Listing</label>
                <select v-model="form.listing_type" :class="field">
                    <option value="sale">For sale</option>
                    <option value="rent">For rent</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Status</label>
                <select v-model="form.status" :class="field">
                    <option v-for="s in ['available','pending','sold','rented']" :key="s" :value="s">{{ s }}</option>
                </select>
            </div>
        </div>

        <label v-if="isAdmin" class="flex items-center gap-3 rounded-xl border border-violet-100 bg-violet-50 px-4 py-3">
            <input type="checkbox" v-model="form.is_featured" class="h-5 w-5 rounded border-violet-300 text-violet-600 focus:ring-violet-500" />
            <span>
                <span class="text-sm font-medium text-violet-900">⭐ Feature this listing</span>
                <span class="block text-xs text-violet-500">Admins only — featured listings appear at the top of the results.</span>
            </span>
        </label>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-sm font-medium">Price</label>
                <input v-model="form.price" type="number" step="0.01" :class="field" />
                <p v-if="form.errors.price" class="text-xs text-red-600">{{ form.errors.price }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium">Bedrooms</label>
                <input v-model="form.bedrooms" type="number" min="0" :class="field" />
            </div>
            <div>
                <label class="block text-sm font-medium">Bathrooms</label>
                <input v-model="form.bathrooms" type="number" min="0" :class="field" />
            </div>
            <div>
                <label class="block text-sm font-medium">Area (sqft)</label>
                <input v-model="form.area_sqft" type="number" min="0" :class="field" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="sm:col-span-4">
                <label class="block text-sm font-medium">Address</label>
                <input v-model="form.address" :class="field" />
                <p v-if="form.errors.address" class="text-xs text-red-600">{{ form.errors.address }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium">City</label>
                <input v-model="form.city" :class="field" />
            </div>
            <div>
                <label class="block text-sm font-medium">State</label>
                <input v-model="form.state" :class="field" />
            </div>
            <div>
                <label class="block text-sm font-medium">Zip</label>
                <input v-model="form.zip" :class="field" />
            </div>
        </div>

        <!-- Map location -->
        <div>
            <label class="mb-2 block text-sm font-medium">Map location</label>

            <MapPicker :latitude="form.latitude" :longitude="form.longitude" @change="onMapPick" />

            <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs text-gray-500">Latitude</label>
                    <input v-model="form.latitude" type="number" step="any" placeholder="click the map" :class="field" />
                    <p v-if="form.errors.latitude" class="text-xs text-red-600">{{ form.errors.latitude }}</p>
                </div>
                <div>
                    <label class="block text-xs text-gray-500">Longitude</label>
                    <input v-model="form.longitude" type="number" step="any" placeholder="click the map" :class="field" />
                    <p v-if="form.errors.longitude" class="text-xs text-red-600">{{ form.errors.longitude }}</p>
                </div>
            </div>
        </div>

        <button :disabled="form.processing" class="rounded-lg bg-gradient-to-r from-violet-600 to-fuchsia-600 px-5 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50">
            {{ submitLabel }}
        </button>
    </form>
</template>
