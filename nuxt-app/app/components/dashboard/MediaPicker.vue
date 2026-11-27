<template>
  <div class="space-y-3 mb-3">
    <UModal v-model:open="isOpen" title="Upload File">
      <UButton v-if="!previewUrl" label="Open" color="neutral" variant="subtle">
        Upload</UButton
      >
      <template #body>
        <UTabs v-model="activeTab" :items="tabItems" />
        <div v-show="activeTab === 'library'">
          <p v-if="mediaStore.error" class="px-4 pt-3 text-sm text-text-error">
            {{ mediaStore.error }}
          </p>
          <div
            class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 p-4"
          >
            <template v-if="mediaStore.loading">
              <USkeleton
                v-for="i in 30"
                :key="i"
                class="w-full aspect-square rounded-md"
              />
            </template>
            <template v-else-if="props.mimeType === 'image'">
              <div
                v-for="media in mediaList"
                :key="media.id"
                class="w-full aspect-square overflow-hidden rounded-md cursor-pointer"
                @click="confirmedFromLibrary(media.original_url)"
              >
                <button>
                  <img
                    :src="media.original_url"
                    class="w-full h-full object-cover"
                  />
                </button>
              </div>
            </template>
            <template v-else-if="props.mimeType === 'audio'">
              <div
                v-for="media in mediaList"
                :key="media.id"
                class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-800"
                @click="confirmedFromLibrary(media.original_url)"
              >
                <button>
                  <UIcon
                    name="i-heroicons-musical-note"
                    class="w-6 h-6 text-gray-400"
                  />
                  <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate">{{ media.name }}</p>
                    <p class="text-xs text-gray-400">{{ media.mime_type }}</p>
                  </div>
                </button>
              </div>
            </template>
            <div v-else-if="props.mimeType === 'video'">
              <div
                v-for="media in mediaList"
                :key="media.id"
                @click="confirmedFromLibrary(media.original_url)"
              >
                <button>
                  <ClientOnly>
                    <VideoPlayer :item="media" />
                  </ClientOnly>
                </button>
              </div>
            </div>
          </div>
          <div class="flex justify-center mt-4">
            <UPagination
              v-model:page="page"
              :total="mediaMeta.total"
              :items-per-page="mediaMeta.per_page"
            />
          </div>
        </div>
        <div
          v-show="activeTab === 'local'"
          class="flex flex-col items-center gap-4"
        >
          <UFileUpload
            v-model="localFile"
            :accept="fileAccept"
            icon="i-lucide-image"
            label="Drop your image here"
            :description="fileHint"
            class="w-96 min-h-48"
          />
          <p v-if="localError" class="text-sm text-text-error">
            {{ localError }}
          </p>
          <UButton v-if="localFile" @click="confirmLocal"> confirm </UButton>
        </div>
      </template>
    </UModal>
    <div v-if="previewUrl" class="max-w-2xs space-y-3">
      <UButton @click="removeImg">remove</UButton>
      <img
        v-if="props.mimeType === 'image'"
        :src="previewUrl"
        class="w-full h-48 object-cover rounded-lg"
        alt="thumbnail"
      />
      <video
        v-else-if="props.mimeType === 'video'"
        :src="previewUrl"
        class="w-full h-48 rounded-lg"
        controls
      />
      <audio
        v-else-if="props.mimeType === 'audio'"
        :src="previewUrl"
        class="w-full"
        controls
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { TabsItem } from "@nuxt/ui";
import VideoPlayer from "./media/VideoPlayer.vue";

const activeTab = ref("local");
const tabItems = ref<TabsItem[]>([
  {
    label: "Local",
    value: "local",
  },
  {
    label: "Media Library",
    value: "library",
  },
]);

const mediaStore = useMediaStore();

const isOpen = ref(false);
const selected = defineModel<string | File | null>();

const mediaList = computed(() => {
  if (props.mimeType === "image") return mediaStore.ImageMedia;
  if (props.mimeType === "audio") return mediaStore.AudioMedia;
  if (props.mimeType === "video") return mediaStore.VideoMedia;
  return [];
});

const mediaMeta = computed(() => {
  if (props.mimeType === "image") return mediaStore.imageMeta;
  if (props.mimeType === "audio") return mediaStore.audioMeta;
  if (props.mimeType === "video") return mediaStore.videoMeta;
  return mediaStore.meta;
});

const page = computed({
  get: () => mediaMeta.value.current_page,
  set: (p) => void mediaStore.getMedia(p, props.mimeType),
});

// load when the picker opens: fetching on mount fought with the list pages
// over the shared per-type buckets
watch(isOpen, async (open) => {
  if (!open) return;
  // setting the page fetches through the computed setter above
  if (page.value === 1) await mediaStore.getMedia(1, props.mimeType);
  else page.value = 1;
});

const removeImg = () => {
  selected.value = null;
  localFile.value = undefined;
};

/**
 * Return a preview URL for the selected media.
 */
const previewUrl = computed(() => {
  if (!selected.value) return null;
  if (typeof selected.value === "string") return selected.value;
  return URL.createObjectURL(selected.value as File);
});

const confirmedFromLibrary = (url: string) => {
  selected.value = url;
  isOpen.value = false;
};

const localFile = ref<File | undefined>();
const localError = ref<string | null>(null);

const IMAGE_TYPES = ["image/jpeg", "image/png", "image/webp", "image/gif"];

const fileAccept = computed(() =>
  props.mimeType === "image"
    ? IMAGE_TYPES.join(",")
    : props.accept ?? `${props.mimeType}/*`,
);

const fileHint = computed(() => {
  if (props.mimeType !== "image") return "";
  const types = "JPG, PNG, WebP or GIF";
  return props.maxSizeMb ? `${types} (max. ${props.maxSizeMb}MB)` : types;
});

const validateLocal = (file: File) => {
  if (props.mimeType !== "image") return true;
  if (!IMAGE_TYPES.includes(file.type)) {
    localError.value = "Only JPG, PNG, WebP or GIF images are allowed.";
    return false;
  }
  // only enforced where the caller passes the limit its API enforces
  if (props.maxSizeMb && file.size > props.maxSizeMb * 1024 * 1024) {
    localError.value = `Image must be ${props.maxSizeMb}MB or smaller.`;
    return false;
  }
  return true;
};

const confirmLocal = () => {
  if (!localFile.value || !validateLocal(localFile.value)) {
    localFile.value = undefined;
    return;
  }
  selected.value = localFile.value;
  isOpen.value = false;
};

watch(localFile, (file) => {
  localError.value = null;
  if (!file) return;
  if (!validateLocal(file)) {
    // a rejected file must never reach the form
    localFile.value = undefined;
    selected.value = null;
    return;
  }
  selected.value = file;
});
const props = defineProps<{
  accept?: string;
  mimeType?: "image" | "audio" | "video";
  maxSizeMb?: number;
}>();
</script>
