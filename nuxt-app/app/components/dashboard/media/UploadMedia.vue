<template>
  <UModal v-model:open="open" :title="`Upload your ${props.collection}`">
    <UButton label="upload" color="neutral" variant="subtle" />
    <template #body>
      <UFileUpload
        v-model="files"
        :accept="`${props.collection}/*`"
        multiple
        class="min-h-48"
      />
      <p v-if="mediaStore.error" class="text-sm text-text-error">
        {{ mediaStore.error }}
      </p>
      <UButton
        label="Confirm"
        :loading="mediaStore.loading"
        @click="handleUpload"
      />
    </template>
  </UModal>
</template>

<script setup lang="ts">
import type { MediaCollection } from "~/types/mediaTypes";

const props = defineProps<{ collection: MediaCollection }>();

const mediaStore = useMediaStore();

const files = ref<File[] | null>(null);
const open = ref(false);
const handleUpload = async () => {
  if (!files.value?.length) return;
  try {
    for (const file of files.value) {
      await mediaStore.uploadMedia({ file, collection: props.collection });
    }
    files.value = null;
    open.value = false;
  } catch {
    // store already set mediaStore.error; keep the modal open so nothing is lost
  }
};
</script>
