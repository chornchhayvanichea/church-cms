<template>
  <div class="p-5 space-y-5">
    <div class="flex items-center gap-2">
      <div class="mr-auto flex gap-2">
        <UploadMedia :collection="MediaCollection.video" />
      </div>
    </div>
    <p v-if="mediaStore.error" class="text-sm text-text-error">
      {{ mediaStore.error }}
    </p>
    <div v-else-if="mediaStore.loading" class="flex justify-center py-12">
      <UIcon name="i-lucide-loader-circle" class="size-6 animate-spin text-gray-400" />
    </div>
    <div
      v-else-if="!videos.length"
      class="py-12 text-center text-sm text-gray-400"
    >
      No videos yet
    </div>
    <div
      v-else
      class="grid gap-5"
      style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr))"
    >
      <div v-for="video in videos" :key="video.id" class="relative group">
        <ClientOnly>
          <VideoPlayer :item="video" />
        </ClientOnly>

        <div
          class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity flex gap-2"
        >
          <UButton
            icon="i-heroicons-trash"
            color="primary"
            variant="ghost"
            size="sm"
            @click="deleteVideo(video.id)"
          />
        </div>
      </div>
    </div>
    <UPagination
      v-model:page="page"
      :total="mediaStore.videoMeta.total"
      :items-per-page="mediaStore.videoMeta.per_page"
      class="flex justify-center mt-8"
    />
  </div>
</template>

<script setup lang="ts">
import { MediaCollection } from "~/types/mediaTypes";
import UploadMedia from "./UploadMedia.vue";
import VideoPlayer from "./VideoPlayer.vue";

const mediaStore = useMediaStore();
const { videos } = storeToRefs(mediaStore);

const page = computed({
  get: () => mediaStore.videoMeta.current_page,
  set: (p) => void mediaStore.getMedia(p, "video"),
});
onMounted(async () => {
  await mediaStore.getMedia(1, "video");
});

const deleteVideo = async (id: number) => {
  await mediaStore.removeMedia(id);
};
</script>

<style scoped></style>
