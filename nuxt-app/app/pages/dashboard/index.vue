<script setup lang="ts">
import { END_POINTS } from "~/constants/api";
import { DASHBOARD_ROUTES } from "~/constants/routes";
import { api } from "~/services/axios";

definePageMeta({ layout: "dashboard", middleware: "dashboard" });

const authStore = useAuthStore();

interface RecentItem {
  type: "blog" | "sermon" | "event";
  id: number;
  title: string;
  user: string | null;
  action: "created" | "updated";
  at: string;
}

const { data: overview } = await useAsyncData(
  "dashboard-overview",
  async () => {
    const res = await api.get<{
      data: {
        blogs: number;
        sermons: number;
        events: number;
        users: number;
        recent: RecentItem[];
      };
    }>(END_POINTS.DASHBOARD.OVERVIEW);
    return res.data.data;
  },
);

const recent = computed(() => overview.value?.recent ?? []);

const typeMeta = {
  blog: { icon: "i-lucide-file-text", to: DASHBOARD_ROUTES.BLOGS_EDIT },
  sermon: { icon: "i-lucide-mic", to: DASHBOARD_ROUTES.SERMONS_EDIT },
  event: { icon: "i-lucide-calendar-days", to: DASHBOARD_ROUTES.EVENTS_EDIT },
} as const;

const formatDate = (at: string) =>
  new Date(at).toLocaleString(undefined, {
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });

const stats = computed(() => [
  {
    label: "Blogs",
    value: overview.value?.blogs ?? 0,
    icon: "i-lucide-book-open",
    to: "/dashboard/blogs",
  },
  {
    label: "Sermons",
    value: overview.value?.sermons ?? 0,
    icon: "i-lucide-mic",
    to: "/dashboard/sermons",
  },
  {
    label: "Events",
    value: overview.value?.events ?? 0,
    icon: "i-lucide-calendar-days",
    to: "/dashboard/events",
  },
  {
    label: "Users",
    value: overview.value?.users ?? 0,
    icon: "i-lucide-users",
    to: "/dashboard/users",
  },
]);

const quickActions = [
  {
    label: "New Blog Post",
    description: "Write and publish an article",
    icon: "i-lucide-file-pen",
    to: "/dashboard/blogs/create",
  },
  {
    label: "New Sermon",
    description: "Upload a sermon recording",
    icon: "i-lucide-mic",
    to: "/dashboard/sermons/create",
  },
  {
    label: "New Event",
    description: "Schedule an upcoming event",
    icon: "i-lucide-calendar-plus",
    to: "/dashboard/events/create",
  },
  {
    label: "Site Settings",
    description: "Edit public page content",
    icon: "i-lucide-settings-2",
    to: "/dashboard/settings/site",
  },
];

const greeting = computed(() => {
  const h = new Date().getHours();
  if (h < 12) return "Good morning";
  if (h < 17) return "Good afternoon";
  return "Good evening";
});
</script>

<template>
  <div class="px-6 py-8 space-y-8">
    <div>
      <p class="text-sm text-muted mb-1">{{ greeting }},</p>
      <h1
        class="text-3xl font-medium text-text-primary dark:text-text-primary-dark serif tracking-tight"
      >
        {{ authStore.user?.name ?? "Welcome back" }}
      </h1>
      <p class="text-sm text-muted mt-1">
        Here's an overview of your church content.
      </p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <NuxtLink
        v-for="stat in stats"
        :key="stat.label"
        :to="stat.to"
        class="group rounded-lg border border-border dark:border-border-dark bg-surface dark:bg-surface-dark p-4 hover:border-brand-hover dark:hover:border-brand-hover transition-colors focus-ring"
      >
        <div class="flex items-start justify-between mb-3">
          <div
            class="w-8 h-8 rounded-md bg-brand-subtle dark:bg-brand-subtle flex items-center justify-center shrink-0"
          >
            <UIcon :name="stat.icon" class="w-4 h-4 text-brand dark:text-brand" />
          </div>
        </div>
        <p
          class="text-2xl font-semibold text-text-primary dark:text-text-primary-dark mb-0.5 serif tabular-nums"
        >
          {{ stat.value }}
        </p>
        <p class="text-sm text-text-muted dark:text-text-muted-dark sans">
          {{ stat.label }}
        </p>
      </NuxtLink>
    </div>

    <div>
      <p class="text-xs font-semibold text-text-muted dark:text-text-muted-dark uppercase tracking-wider mb-3 sans">
        Quick Actions
      </p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <NuxtLink
          v-for="action in quickActions"
          :key="action.label"
          :to="action.to"
          class="flex items-center gap-3 rounded-lg border border-dashed border-border dark:border-border-dark p-3 hover:border-brand-hover dark:hover:border-brand-hover transition-colors group focus-ring"
        >
          <div
            class="w-8 h-8 rounded-md bg-brand-subtle dark:bg-brand-subtle flex items-center justify-center shrink-0"
          >
            <UIcon :name="action.icon" class="w-4 h-4 text-brand dark:text-brand" />
          </div>
          <div>
            <p class="text-sm font-semibold text-text-primary dark:text-text-primary-dark sans">
              {{ action.label }}
            </p>
            <p class="text-xs text-text-muted dark:text-text-muted-dark sans">
              {{ action.description }}
            </p>
          </div>
          <UIcon
            name="i-lucide-arrow-right"
            class="w-3 h-3 text-text-muted dark:text-text-muted-dark ml-auto opacity-0 group-hover:opacity-100 transition-opacity"
          />
        </NuxtLink>
      </div>
    </div>
    <div>
      <p class="text-xs font-semibold text-text-muted dark:text-text-muted-dark uppercase tracking-wider mb-3 sans">
        Recent Activity
      </p>
      <div
        class="rounded-lg border border-border dark:border-border-dark bg-surface dark:bg-surface-dark overflow-x-auto"
      >
        <table class="w-full text-sm">
          <thead>
            <tr
              class="border-b border-border dark:border-border-dark text-left text-xs uppercase tracking-wider text-text-muted dark:text-text-muted-dark sans"
            >
              <th class="px-4 py-3 font-semibold">Item</th>
              <th class="px-4 py-3 font-semibold">Action</th>
              <th class="px-4 py-3 font-semibold">By</th>
              <th class="px-4 py-3 font-semibold text-right">When</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in recent"
              :key="`${item.type}-${item.id}`"
              class="border-b border-border dark:border-border-dark last:border-0 hover:bg-surface-muted dark:hover:bg-surface-hover-dark transition-colors"
            >
              <td class="px-4 py-3">
                <NuxtLink
                  :to="typeMeta[item.type].to(item.id)"
                  class="flex items-center gap-2 font-medium text-text-primary dark:text-text-primary-dark hover:text-brand transition-colors focus-ring"
                >
                  <UIcon
                    :name="typeMeta[item.type].icon"
                    class="w-4 h-4 text-brand shrink-0"
                  />
                  <span class="truncate max-w-[32ch]">{{ item.title }}</span>
                </NuxtLink>
              </td>
              <td
                class="px-4 py-3 text-text-muted dark:text-text-muted-dark capitalize whitespace-nowrap"
              >
                {{ item.action }}
              </td>
              <td
                class="px-4 py-3 text-text-muted dark:text-text-muted-dark whitespace-nowrap"
              >
                {{ item.user ?? "—" }}
              </td>
              <td
                class="px-4 py-3 text-right text-text-muted dark:text-text-muted-dark whitespace-nowrap"
              >
                {{ formatDate(item.at) }}
              </td>
            </tr>
            <tr v-if="!recent.length">
              <td
                colspan="4"
                class="px-4 py-8 text-center text-sm text-text-muted dark:text-text-muted-dark"
              >
                No activity yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
