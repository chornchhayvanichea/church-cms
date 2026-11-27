<script setup lang="ts">
import type { PublicSermonIndexParams } from "~/services/sermons";
import sermonBg from "~/assets/images/sermon.png";

const sermonStore = useSermonStore();
const { publicSermons, publicMeta, publicLoading } = storeToRefs(sermonStore);

const search = ref("");
const page = ref(1);
const seriesFilter = ref<number | null>(null);

const buildParams = (): PublicSermonIndexParams => ({
  page: page.value,
  "filter[title]": search.value || undefined,
  "filter[series_id]": seriesFilter.value ?? undefined,
});

const [{ refresh }, { settings }] = await Promise.all([
  useAsyncData("public-sermons", () => sermonStore.getPublicSermons(buildParams())),
  usePublicSettings(),
]);

watch(page, () => refresh());
watch(seriesFilter, () => { page.value = 1; sermonStore.getPublicSermons(buildParams()); });

let searchTimer: ReturnType<typeof setTimeout>;
watch(search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => { page.value = 1; sermonStore.getPublicSermons(buildParams()); }, 400);
});

const seriesList = computed(() => {
  const map = new Map<number, string>();
  publicSermons.value.forEach((s) => { if (s.series) map.set(s.series.id, s.series.name); });
  return Array.from(map.entries()).map(([id, name]) => ({ id, name }));
});

const formatDate = (d: string) =>
  d ? new Date(d).toLocaleDateString("en-US", { month: "short", day: "numeric", year: "numeric" }) : "";
</script>

<template>
  <div>
    <!-- Hero -->
    <div
      class="relative min-h-[44vh] flex items-end bg-surface-dark bg-cover bg-center overflow-hidden"
      :style="{ backgroundImage: `url(${sermonBg})` }"
    >
      <div class="absolute inset-0 bg-gradient-to-b from-surface-dark/30 via-surface-dark/30 to-surface-dark/80" />
      <div class="relative z-10 w-full max-w-3xl mx-auto px-5 sm:px-8 pt-28 pb-10 sm:pb-12">
        <div class="flex items-center gap-3 mb-4">
          <div class="h-px w-8 bg-brand opacity-60" />
          <p class="text-brand text-[0.65rem] font-medium tracking-[0.25em] uppercase opacity-80 sans">The Word</p>
          <div class="h-px w-8 bg-brand opacity-60" />
        </div>
        <h1
          class="text-text-inverse leading-none serif text-4xl sm:text-5xl lg:text-6xl tracking-tight"
        >
          {{ settings.sermons_hero_title || 'Sermons' }}
        </h1>
        <p class="text-text-inverse/55 text-base leading-relaxed mt-3 max-w-lg sans font-light;">
          {{ settings.sermons_hero_description || 'Listen to messages that encourage, challenge, and grow your faith.' }}
        </p>
      </div>
    </div>

    <UContainer class="max-w-3xl py-10">
      <!-- Search + series filter -->
      <div class="flex items-center justify-between mb-6">
        <div v-if="seriesList.length" class="flex gap-2 flex-wrap">
          <button
            class="text-sm px-3 py-1 rounded-full border transition-colors focus-ring"
            :class="
              seriesFilter === null
                ? 'border-text-primary dark:border-text-primary-dark text-text-primary dark:text-text-primary-dark'
                : 'border-border dark:border-border-dark text-text-secondary dark:text-text-secondary-dark hover:border-border-hover dark:hover:border-border-hover'
            "
            @click="seriesFilter = null"
          >
            All
          </button>
          <button
            v-for="s in seriesList"
            :key="s.id"
            class="text-sm px-3 py-1 rounded-full border transition-colors focus-ring"
            :class="
              seriesFilter === s.id
                ? 'border-text-primary dark:border-text-primary-dark text-text-primary dark:text-text-primary-dark'
                : 'border-border dark:border-border-dark text-text-secondary dark:text-text-secondary-dark hover:border-border-hover dark:hover:border-border-hover'
            "
            @click="seriesFilter = s.id"
          >
            {{ s.name }}
          </button>
        </div>
        <div v-else />
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Search..."
          size="sm"
          variant="soft"
          class="w-48"
        />
      </div>

      <!-- Loading -->
      <div v-if="publicLoading" class="space-y-8">
        <div v-for="i in 5" :key="i" class="flex gap-5 animate-pulse">
          <div class="w-28 h-20 bg-surface-muted dark:bg-surface-hover-dark rounded shrink-0" />
          <div class="flex-1 space-y-3">
            <div class="h-5 bg-surface-muted dark:bg-surface-hover-dark rounded w-3/4" />
            <div class="h-4 bg-surface-muted dark:bg-surface-hover-dark rounded w-full" />
            <div class="h-3 bg-surface-muted dark:bg-surface-hover-dark rounded w-32" />
          </div>
        </div>
      </div>

      <!-- Empty -->
      <div v-else-if="publicSermons.length === 0" class="py-20 text-center text-text-muted dark:text-text-muted-dark sans">
        <p>No sermons yet.</p>
      </div>

      <!-- Feed -->
      <div v-else class="divide-y divide-border dark:divide-border-dark">
        <NuxtLink
          v-for="sermon in publicSermons"
          :key="sermon.id"
          :to="`/sermons/${sermon.slug}`"
          class="group flex gap-5 py-6 items-start focus-ring"
        >
          <div class="relative w-32 h-20 shrink-0 overflow-hidden rounded-lg border border-border dark:border-border-dark bg-surface-muted dark:bg-surface-hover-dark">
            <img
              v-if="sermon.thumbnail"
              :src="sermon.thumbnail"
              :alt="sermon.title"
              class="w-full h-full object-cover group-hover:opacity-90 transition-opacity duration-300"
            />
            <div v-else class="w-full h-full bg-surface-muted dark:bg-surface-hover-dark" />
            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
              <UIcon name="i-lucide-play" class="w-6 h-6 text-text-inverse" />
            </div>
          </div>

          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 text-xs text-text-muted dark:text-text-muted-dark mb-1.5 sans">
              <span v-if="sermon.series">{{ sermon.series.name }}</span>
              <span v-if="sermon.series">&bull;</span>
              <span>{{ formatDate(sermon.sermon_date) }}</span>
            </div>
            <h2 class="text-base font-bold text-text-primary dark:text-text-primary-dark group-hover:text-brand dark:group-hover:text-brand transition-colors leading-snug mb-1">
              {{ sermon.title }}
            </h2>
            <p v-if="sermon.description" class="text-sm text-text-secondary dark:text-text-secondary-dark line-clamp-2 mb-2 sans">
              {{ sermon.description }}
            </p>
            <div class="flex items-center gap-3 text-xs text-text-muted dark:text-text-muted-dark sans">
              <span v-if="sermon.speaker">{{ sermon.speaker }}</span>
              <span v-if="sermon.video" class="flex items-center gap-1">
                <UIcon name="i-lucide-video" class="w-3 h-3" /> Video
              </span>
              <span v-if="sermon.audio" class="flex items-center gap-1">
                <UIcon name="i-lucide-headphones" class="w-3 h-3" /> Audio
              </span>
            </div>
          </div>
        </NuxtLink>
      </div>

      <!-- Pagination -->
      <div v-if="publicMeta.last_page > 1" class="flex justify-center mt-10 pt-8 border-t border-border dark:border-border-dark">
        <UPagination v-model:page="page" :total="publicMeta.total" :items-per-page="publicMeta.per_page" />
      </div>
    </UContainer>
  </div>
</template>
