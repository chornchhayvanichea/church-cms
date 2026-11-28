<script setup lang="ts">
import { DASHBOARD_ROUTES } from "~/constants/routes";

const settingStore = useSettingStore();
const { settings } = storeToRefs(settingStore);

const quickLinks = [
  { label: "Home", to: "/" },
  { label: "About", to: "/about" },
  { label: "Sermons", to: "/sermons" },
  { label: "Events", to: "/events" },
  { label: "Blog", to: "/blogs" },
  { label: "Contact", to: "/contact" },
];

const moreLinks = [
  { label: "Donate", to: "/donate" },
  { label: "Staff Login", to: DASHBOARD_ROUTES.AUTH_LOGIN },
];
</script>

<template>
  <footer class="relative overflow-hidden bg-surface-dark text-text-inverse">
    <div
      class="relative mx-auto max-w-7xl px-5 pt-16 pb-8 sm:px-8 sm:pt-20 sm:pb-10"
    >
      <!-- Top: brand + link columns -->
      <div
        class="grid grid-cols-2 gap-x-8 gap-y-12 lg:grid-cols-12 lg:gap-x-12"
      >
        <!-- Brand -->
        <div class="col-span-2 space-y-5 lg:col-span-4">
          <div class="flex items-center gap-3">
            <div class="rounded-md bg-white/10 p-2">
              <LogoComponent class="h-5 w-auto" />
            </div>
            <span class="serif text-lg font-medium text-text-inverse">
              {{ settings.site_name || "Jesus Saves You" }}
            </span>
          </div>
          <p class="max-w-xs text-sm leading-relaxed text-text-inverse/55">
            {{
              settings.footer_description ||
              settings.site_tagline ||
              "A community built on faith, hope, and love."
            }}
          </p>
          <div class="flex items-center gap-2">
            <div class="h-px w-8 bg-brand opacity-60" />
            <svg
              width="10"
              height="14"
              viewBox="0 0 10 14"
              fill="none"
              class="opacity-60"
            >
              <rect x="3.5" y="0" width="3" height="14" rx="0.5" fill="#c9a96e" />
              <rect x="0" y="4" width="10" height="3" rx="0.5" fill="#c9a96e" />
            </svg>
            <div class="h-px w-8 bg-brand opacity-60" />
          </div>
        </div>

        <!-- Quick Links -->
        <div class="col-span-1 space-y-4 lg:col-span-2">
          <h3
            class="sans text-[0.6875rem] font-semibold tracking-[0.16em] text-text-inverse/40 uppercase"
          >
            Quick Links
          </h3>
          <ul class="space-y-3">
            <li v-for="link in quickLinks" :key="link.label">
              <NuxtLink
                :to="link.to"
                class="text-sm text-text-inverse/60 transition-colors duration-150 hover:text-text-inverse"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>

        <!-- Contact -->
        <div class="col-span-1 space-y-4 lg:col-span-3">
          <h3
            class="sans text-[0.6875rem] font-semibold tracking-[0.16em] text-text-inverse/40 uppercase"
          >
            Contact Us
          </h3>
          <ul class="space-y-3.5 text-sm text-text-inverse/60">
            <li v-if="settings.church_address" class="flex items-start gap-3">
              <UIcon
                name="i-lucide-map-pin"
                class="mt-0.5 size-4 shrink-0 text-brand"
              />
              <span>
                {{ settings.church_address
                }}<span v-if="settings.church_city">, {{ settings.church_city }}</span>
              </span>
            </li>
            <li v-if="settings.church_phone">
              <a
                :href="`tel:${settings.church_phone}`"
                class="flex items-center gap-3 transition-colors hover:text-text-inverse"
              >
                <UIcon name="i-lucide-phone" class="size-4 shrink-0 text-brand" />
                {{ settings.church_phone }}
              </a>
            </li>
            <li v-if="settings.church_email">
              <a
                :href="`mailto:${settings.church_email}`"
                class="flex items-center gap-3 transition-colors hover:text-text-inverse"
              >
                <UIcon name="i-lucide-mail" class="size-4 shrink-0 text-brand" />
                {{ settings.church_email }}
              </a>
            </li>
            <li v-if="settings.church_service_time" class="flex items-center gap-3">
              <UIcon name="i-lucide-clock" class="size-4 shrink-0 text-brand" />
              {{ settings.church_service_time }}
            </li>
          </ul>
        </div>

        <!-- More -->
        <div class="col-span-2 space-y-4 lg:col-span-3">
          <h3
            class="sans text-[0.6875rem] font-semibold tracking-[0.16em] text-text-inverse/40 uppercase"
          >
            More
          </h3>
          <ul class="space-y-3">
            <li v-for="link in moreLinks" :key="link.label">
              <NuxtLink
                :to="link.to"
                class="text-sm text-text-inverse/60 transition-colors duration-150 hover:text-text-inverse"
              >
                {{ link.label }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>

      <!-- Bottom bar -->
      <div
        class="mt-14 flex flex-col gap-3 border-t border-white/10 pt-7 sm:flex-row sm:items-center sm:justify-between"
      >
        <p class="sans text-xs tracking-wide text-text-inverse/40">
          © {{ new Date().getFullYear() }}
          {{ settings.site_name || "Jesus Saves You" }}. All rights reserved.
        </p>
        <p class="serif text-xs italic text-text-inverse/35">
          "For God so loved the world..." — John 3:16
        </p>
      </div>
    </div>
  </footer>
</template>

<style scoped>
.serif {
  font-family: "Cormorant Garamond", serif;
}
.sans {
  font-family: "DM Sans", sans-serif;
}
</style>
