<template>
  <div class="space-y-5 p-5">
    <!-- Blog Posts Grid -->
    <div class="flex items-center gap-2">
      <div class="mr-auto flex gap-2">
        <!-- layout template for misc-->
        <USelect v-model="sortValue" :items="sortItems" />
        <UploadMedia :collection="MediaCollection.image" />
      </div>

      <UButton icon="i-lucide-grid-2x2" variant="outline" />
      <UButton icon="i-lucide-list" variant="outline" />
    </div>
    <p v-if="mediaStore.error" class="text-sm text-text-error">
      {{ mediaStore.error }}
    </p>
    <div v-else-if="mediaStore.loading" class="flex justify-center py-12">
      <UIcon name="i-lucide-loader-circle" class="size-6 animate-spin text-gray-400" />
    </div>
    <div
      v-else-if="!filteredImages.length"
      class="py-12 text-center text-sm text-gray-400"
    >
      No images yet
    </div>
    <div
      v-else
      class="grid gap-3"
      style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr))"
    >
      <div
        v-for="image in filteredImages"
        :key="image.id"
        class="relative group"
      >
        <UCard
          :ui="{
            root: 'rounded-none',
            body: 'p-0 sm:p-0',
          }"
          variant="soft"
        >
          <img :src="image.original_url" class="w-full h-48 object-cover" />
        </UCard>
        <!-- Action buttons on hover -->
        <div
          class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity flex gap-2"
        >
          <UButton
            icon="i-heroicons-eye"
            color="primary"
            variant="ghost"
            size="sm"
            @click="openPreview(image.original_url)"
          />
          <UButton
            icon="i-heroicons-trash"
            color="primary"
            variant="ghost"
            size="sm"
            @click="deleteImage(image.id)"
          />
        </div>
      </div>
    </div>
    <UModal v-model:open="isOpen" fullscreen>
      <template #content>
        <div
          class="relative w-full h-full flex items-center justify-center bg-black"
        >
          <UButton
            icon="i-heroicons-x-mark"
            color="primary"
            variant="ghost"
            class="absolute top-4 right-4 z-10"
            @click="isOpen = false"
          />
          <img
            :src="selectedImage!"
            class="max-w-full max-h-full object-contain cursor-zoom-in"
            :style="{
              transform: `scale(${zoom})`,
              transition: 'transform 0.2s',
            }"
            @wheel.prevent="handleZoom"
          />
        </div>
      </template>
    </UModal>
    <UPagination
      v-model:page="page"
      :total="mediaStore.imageMeta.total"
      :items-per-page="mediaStore.imageMeta.per_page"
      class="flex justify-center mt-8"
    />
  </div>
</template>

<script setup lang="ts">
import { MediaCollection } from "~/types/mediaTypes";
import UploadMedia from "./UploadMedia.vue";

const mediaStore = useMediaStore();

const page = computed({
  get: () => mediaStore.imageMeta.current_page,
  // uploads reset the store to page 1, so the page must come from the store
  set: (p) => void mediaStore.getMedia(p, "image"),
});
onMounted(async () => {
  await mediaStore.getMedia(1, "image");
});

const sortItems = ref([
  "Recents",
  "Last week",
  "Last month",
  "Decend",
  "Ascend",
]);
const sortValue = useState("sort", () => "Ascend");

const selectedImage = ref<string | null>(null);
const isOpen = ref(false);

const zoom = ref(1);
const handleZoom = (e: WheelEvent) => {
  zoom.value = Math.min(Math.max(zoom.value - e.deltaY * 0.001, 0.5), 5);
};

const openPreview = (url: string) => {
  selectedImage.value = url;
  zoom.value = 1;
  isOpen.value = true;
};
const { images } = storeToRefs(mediaStore);

const deleteImage = async (id: number) => {
  await mediaStore.removeMedia(id);
};
const filteredImages = computed(() => images.value);
</script>
