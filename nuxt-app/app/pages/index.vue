<script setup lang="ts">
import type { PageFeatureProps } from "@nuxt/ui";
import crosswheat from "~/assets/images/crosswheat.jpg";
import sermon from "~/assets/images/sermon.png";

const sermonStore = useSermonStore();
const blogStore = useBlogStore();
const eventStore = useEventStore();

const { publicSermons } = storeToRefs(sermonStore);
const { publicBlogs } = storeToRefs(blogStore);
const { publicEvents } = storeToRefs(eventStore);

const [, , , { settings }] = await Promise.all([
  useAsyncData("home-sermons", () => sermonStore.getPublicSermons({ page: 1 })),
  useAsyncData("home-blogs", () => blogStore.getPublicBlogs({ page: 1 })),
  useAsyncData("home-events", () => eventStore.getPublicEvents({ page: 1 })),
  usePublicSettings(),
]);

const latestSermons = computed(() => publicSermons.value.slice(0, 3));
const latestBlogs = computed(() => publicBlogs.value.slice(0, 4));
const upcomingEvents = computed(() => publicEvents.value.slice(0, 3));

const formatDate = (d: string) =>
  d
    ? new Date(d).toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
      })
    : "";

const formatTime = (t: string) =>
  t
    ? new Date(`1970-01-01T${t}`).toLocaleTimeString("en-US", {
        hour: "numeric",
        minute: "2-digit",
      })
    : "";

const stats = computed(() => [
  {
    number: settings.value.home_stat_1_number || "500+",
    label: settings.value.home_stat_1_label || "Active Members",
  },
  {
    number: settings.value.home_stat_2_number || "25+",
    label: settings.value.home_stat_2_label || "Years Serving",
  },
  {
    number: settings.value.home_stat_3_number || "100%",
    label: settings.value.home_stat_3_label || "Faith Based",
  },
]);

const ministries = computed<PageFeatureProps[]>(() => [
  {
    title: settings.value.home_ministry_1_title || "Children's Ministry",
    description: settings.value.home_ministry_1_desc || "",
    icon: "i-lucide-smile",
  },
  {
    title: settings.value.home_ministry_2_title || "Youth Ministry",
    description: settings.value.home_ministry_2_desc || "",
    icon: "i-lucide-zap",
  },
  {
    title: settings.value.home_ministry_3_title || "Community Outreach",
    description: settings.value.home_ministry_3_desc || "",
    icon: "i-lucide-heart",
  },
  {
    title: settings.value.home_ministry_4_title || "Small Groups",
    description: settings.value.home_ministry_4_desc || "",
    icon: "i-lucide-users-round",
  },
]);

const ctaLinks = [{ label: "Get in Touch", to: "/contact" }];
const listenLinks = [
  { label: "Listen", to: "/sermons", icon: "i-lucide-square-play" },
];
</script>

<template>
  <div class="overflow-hidden">
    <!-- Hero -->
    <div
      class="relative w-full min-h-[85vh] flex items-center justify-center bg-surface-dark overflow-hidden"
    >
      <img
        :src="crosswheat"
        alt=""
        class="absolute inset-0 w-full h-full object-cover opacity-30"
      />
      <div
        class="absolute inset-0 bg-gradient-to-b from-surface-dark/40 via-transparent to-surface-dark/80"
      />

      <div class="relative z-10 text-center px-6 max-w-4xl pt-16 pb-12">
        <!-- Overline -->
        <div class="flex items-center justify-center gap-3 mb-6">
          <div class="h-px w-10 bg-brand opacity-60" />
          <p
            class="text-brand text-[0.65rem] font-medium tracking-[0.25em] uppercase opacity-80 sans"
          >
            Welcome to JSY Church
          </p>
          <div class="h-px w-10 bg-brand opacity-60" />
        </div>

        <h1
          class="text-text-inverse leading-none mb-6 serif text-5xl sm:text-6xl lg:text-7xl tracking-tight"
        >
          {{ settings.home_hero_title || "Test deployment" }}
        </h1>

        <p
          class="text-text-inverse/60 text-base sm:text-lg leading-relaxed mb-10 max-w-lg mx-auto sans font-light"
        >
          {{
            settings.home_hero_description ||
            "A community built on faith, hope, and love. Join us every Sunday."
          }}
        </p>

        <div class="flex flex-wrap gap-3 justify-center">
          <NuxtLink
            to="/sermons"
            class="inline-flex items-center gap-2 px-6 py-3 bg-text-inverse text-surface-dark text-sm font-medium rounded-full hover:bg-text-inverse/90 transition-colors focus-ring sans"
          >
            <UIcon name="i-lucide-play" class="w-4 h-4" />
            Listen to Sermons
          </NuxtLink>
          <NuxtLink
            to="/about"
            class="inline-flex items-center gap-2 px-6 py-3 border border-text-inverse/40 text-text-inverse text-sm font-medium rounded-full hover:bg-text-inverse/10 hover:border-text-inverse/60 transition-colors focus-ring sans"
          >
            Our Story
          </NuxtLink>
        </div>

        <!-- Scroll hint -->
        <div
          class="absolute bottom-8 left-1/2 -translate-x-1/2 flex flex-col items-center gap-2 opacity-40"
        >
          <div class="w-px h-8 bg-text-inverse animate-pulse" />
        </div>
      </div>
    </div>

    <!-- Ministries -->
    <UPageSection
      title="Ministries"
      headline="Our Mission"
      :features="ministries"
      :ui="{ features: 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6' }"
      class="bg-surface-muted dark:bg-surface-muted-dark"
    />

    <!-- Stats -->
    <section class="relative bg-surface-dark py-12 sm:py-16 overflow-hidden">
      <div class="absolute inset-0 opacity-[0.03]">
        <div
          class="absolute inset-0"
          style="background-image: radial-gradient(circle, #ffffff 1px, transparent 1px); background-size: 28px 28px;"
        />
      </div>
      <UContainer class="relative">
        <div class="grid grid-cols-3 divide-x divide-text-inverse/10">
          <div
            v-for="stat in stats"
            :key="stat.label"
            class="text-center px-4 sm:px-8"
          >
            <p
              class="text-brand tabular-nums mb-1.5 serif text-3xl sm:text-4xl font-medium"
            >
              {{ stat.number }}
            </p>
            <p
              class="text-text-inverse/45 text-xs sm:text-sm tracking-wide sans font-light"
            >
              {{ stat.label }}
            </p>
          </div>
        </div>
      </UContainer>
    </section>

    <!-- Upcoming Events -->
    <UPageSection
      title="Upcoming Events"
      description="Join us for these exciting spiritual gatherings and community events."
      headline="What's Happening"
    >
      <div v-if="upcomingEvents.length" class="space-y-6">
        <template v-for="(event, idx) in upcomingEvents" :key="event.id">
          <div class="flex flex-col sm:flex-row gap-6 items-start">
            <div class="flex-1 p-4 sm:p-6">
              <div class="flex items-center gap-2 text-sm text-text-muted mb-2 sans">
                <UIcon name="i-lucide-calendar" class="w-4 h-4" />
                <span>{{ formatDate(event.event_date) }}</span>
                <span v-if="event.event_time"
                  >&bull; {{ formatTime(event.event_time) }}</span
                >
              </div>
              <h3
                class="text-2xl sm:text-3xl font-bold text-text-primary dark:text-text-primary-dark mb-3 serif"
              >
                {{ event.title }}
              </h3>
              <p
                v-if="event.description"
                class="text-base text-text-secondary dark:text-text-secondary-dark mb-4 leading-relaxed sans"
              >
                {{ event.description }}
              </p>
              <NuxtLink
                to="/events"
                class="inline-flex items-center gap-2 text-brand font-semibold hover:text-brand-hover transition-colors focus-ring sans"
              >
                See all events
                <UIcon name="i-lucide-arrow-right" class="w-4 h-4" />
              </NuxtLink>
            </div>
            <div
              class="w-full sm:w-96 h-64 sm:h-80 rounded-lg overflow-hidden border border-border dark:border-border-dark shrink-0 bg-surface-muted dark:bg-surface-muted-dark"
            >
              <img
                v-if="event.image"
                :src="event.image"
                :alt="event.title"
                class="w-full h-full object-cover"
              />
              <div
                v-else
                class="w-full h-full flex items-center justify-center"
              >
                <UIcon
                  name="i-lucide-calendar"
                  class="w-12 h-12 text-text-muted dark:text-text-muted-dark"
                />
              </div>
            </div>
          </div>
          <USeparator v-if="idx < upcomingEvents.length - 1" />
        </template>
      </div>
      <div v-else class="py-10 text-center text-text-muted text-sm sans">
        No upcoming events. Check back soon.
      </div>
    </UPageSection>

    <!-- Latest Sermon -->
    <UPageSection
      class="bg-cover bg-center min-h-[40vh]"
      :style="{
        backgroundImage: `linear-gradient(to bottom, rgba(15,23,42,0.4), rgba(15,23,42,0.8)), url(${sermon})`,
      }"
      title="Latest Sermon"
      orientation="horizontal"
      headline="This week sermon"
      :description="
        settings.home_sermon_section_desc ||
        'Join us every week as we dive into Scripture and grow together in faith.'
      "
      :links="listenLinks"
      :ui="{ description: 'text-text-inverse', title: 'text-text-inverse/90' }"
    />

    <!-- Latest Sermons (real data) -->
    <UContainer class="max-w-3xl py-16">
      <div
        class="flex items-center justify-between pb-4 border-b border-border dark:border-border-dark mb-2"
      >
        <h2
          class="text-text-primary dark:text-text-primary-dark serif text-2xl font-medium tracking-tight"
        >
          Recent Sermons
        </h2>
        <NuxtLink
          to="/sermons"
          class="text-sm text-text-muted hover:text-text-secondary dark:hover:text-text-secondary-dark transition-colors focus-ring sans"
        >
          All sermons →
        </NuxtLink>
      </div>

      <div
        v-if="latestSermons.length"
        class="divide-y divide-border dark:divide-border-dark"
      >
        <NuxtLink
          v-for="s in latestSermons"
          :key="s.id"
          :to="`/sermons/${s.slug}`"
          class="group flex gap-5 py-6 items-start focus-ring"
        >
          <div
            class="relative w-32 h-20 shrink-0 overflow-hidden rounded-lg border border-border dark:border-border-dark bg-surface-muted dark:bg-surface-muted-dark"
          >
            <img
              v-if="s.thumbnail"
              :src="s.thumbnail"
              :alt="s.title"
              class="w-full h-full object-cover group-hover:opacity-90 transition-opacity duration-300"
            />
            <div v-else class="w-full h-full bg-surface-muted dark:bg-surface-muted-dark" />
            <div
              class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300"
            >
              <UIcon
                name="i-lucide-play"
                class="w-6 h-6 text-text-inverse"
              />
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <div
              class="flex items-center gap-2 text-xs text-text-muted dark:text-text-muted-dark mb-1.5 sans"
            >
              <span v-if="s.series">{{ s.series.name }}</span>
              <span v-if="s.series">&bull;</span>
              <span>{{ formatDate(s.sermon_date) }}</span>
            </div>
            <h3
              class="text-base font-bold text-text-primary dark:text-text-primary-dark group-hover:text-brand dark:group-hover:text-brand transition-colors leading-snug mb-1"
            >
              {{ s.title }}
            </h3>
            <p
              v-if="s.description"
              class="text-sm text-text-secondary dark:text-text-secondary-dark line-clamp-2"
            >
              {{ s.description }}
            </p>
          </div>
        </NuxtLink>
      </div>
      <div v-else class="py-12 text-center text-text-muted text-sm sans">
        No sermons yet.
      </div>
    </UContainer>

    <div class="border-t border-border dark:border-border-dark" />

    <!-- Latest Blogs (real data) -->
    <UContainer class="max-w-3xl py-16">
      <div
        class="flex items-center justify-between pb-4 border-b border-border dark:border-border-dark mb-2"
      >
        <h2
          class="text-text-primary dark:text-text-primary-dark serif text-2xl font-medium tracking-tight"
        >
          Latest Articles
        </h2>
        <NuxtLink
          to="/blogs"
          class="text-sm text-text-muted hover:text-text-secondary dark:hover:text-text-secondary-dark transition-colors focus-ring sans"
        >
          All articles →
        </NuxtLink>
      </div>

      <div
        v-if="latestBlogs.length"
        class="divide-y divide-border dark:divide-border-dark"
      >
        <NuxtLink
          v-for="blog in latestBlogs"
          :key="blog.id"
          :to="`/blogs/${blog.slug}`"
          class="group flex gap-6 py-6 items-start focus-ring"
        >
          <div class="flex-1 min-w-0">
            <div
              class="flex items-center gap-2 text-sm text-text-muted dark:text-text-muted-dark mb-2 sans"
            >
              <span>{{ blog.author?.name }}</span>
              <span>&bull;</span>
              <span>{{ formatDate(blog.published_at) }}</span>
            </div>
            <h3
              class="text-xl font-bold text-text-primary dark:text-text-primary-dark group-hover:text-brand dark:group-hover:text-brand transition-colors leading-snug mb-2"
            >
              {{ blog.title }}
            </h3>
            <p
              v-if="blog.excerpt"
              class="text-text-secondary dark:text-text-secondary-dark leading-relaxed line-clamp-2 text-sm sans"
            >
              {{ blog.excerpt }}
            </p>
          </div>
          <div
            v-if="blog.thumbnail"
            class="w-28 h-20 shrink-0 overflow-hidden rounded-lg border border-border dark:border-border-dark bg-surface-muted dark:bg-surface-muted-dark"
          >
            <img
              :src="blog.thumbnail"
              :alt="blog.title"
              class="w-full h-full object-cover group-hover:opacity-90 transition-opacity duration-300"
            />
          </div>
        </NuxtLink>
      </div>
      <div v-else class="py-12 text-center text-text-muted text-sm sans">
        No articles yet.
      </div>
    </UContainer>

    <!-- CTA -->
    <UPageCTA
      :title="settings.home_cta_title || 'Ready to Join Our Community?'"
      :description="
        settings.home_cta_description || 'We\'d love to see you this Sunday!'
      "
      :links="ctaLinks"
    />
  </div>
</template>
