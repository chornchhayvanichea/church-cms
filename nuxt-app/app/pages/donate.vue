<script setup lang="ts">
import donateBg from "~/assets/images/crosswheat.jpg";

useHead({ title: "Donate" });

const { settings } = await usePublicSettings();
</script>

<template>
  <div>
    <!-- Hero -->
    <div
      class="relative min-h-[42vh] flex items-center justify-center bg-surface-dark bg-cover bg-center overflow-hidden"
      :style="{ backgroundImage: `url(${donateBg})` }"
    >
      <div class="absolute inset-0 bg-gradient-to-b from-surface-dark/50 via-surface-dark/40 to-surface-dark/70" />
      <div class="relative z-10 text-center px-6 pt-16 pb-12">
        <div class="flex items-center justify-center gap-3 mb-5">
          <div class="h-px w-8 bg-brand opacity-60" />
          <p class="text-brand text-[0.65rem] font-medium tracking-[0.25em] uppercase opacity-80 sans">
            Support Our Mission
          </p>
          <div class="h-px w-8 bg-brand opacity-60" />
        </div>
        <h1
          class="text-text-inverse leading-none mb-4 serif text-4xl sm:text-5xl lg:text-6xl tracking-tight"
        >
          Give
        </h1>
        <p class="text-text-inverse/60 text-base sm:text-lg leading-relaxed max-w-lg mx-auto sans font-light">
          Your generosity helps us serve our community, share the gospel, and grow together in faith.
        </p>
      </div>
    </div>

    <UContainer class="max-w-5xl py-16 sm:py-20">
      <!-- Giving methods -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Bank Transfer -->
        <div class="rounded-lg border border-border dark:border-border-dark bg-surface dark:bg-surface-dark p-6 flex flex-col gap-4">
          <div class="w-10 h-10 rounded-md bg-surface-muted dark:bg-surface-hover-dark flex items-center justify-center shrink-0">
            <UIcon name="i-lucide-landmark" class="w-5 h-5 text-text-muted dark:text-text-muted-dark" />
          </div>
          <div>
            <h2 class="text-lg font-bold text-text-primary dark:text-text-primary-dark mb-1 serif">Bank Transfer</h2>
            <p class="text-sm text-text-secondary dark:text-text-secondary-dark leading-relaxed sans">
              Send a direct transfer to our church account.
            </p>
          </div>
          <div class="space-y-3 pt-1">
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">Bank</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark">{{ settings.donate_bank_name || '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">Account Name</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark">{{ settings.donate_account_name || '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">Account No.</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark tabular-nums">{{ settings.donate_account_no || '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">Routing No.</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark tabular-nums">{{ settings.donate_routing_no || '—' }}</span>
            </div>
          </div>
        </div>

        <!-- Give Online (highlighted) -->
        <div class="rounded-lg border border-border dark:border-border-dark bg-surface dark:bg-surface-dark p-6 flex flex-col gap-5 relative">
          <div class="absolute -top-3 left-1/2 -translate-x-1/2">
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-brand text-text-inverse">
              Recommended
            </span>
          </div>
          <div class="w-10 h-10 rounded-md bg-surface-muted dark:bg-surface-hover-dark flex items-center justify-center shrink-0">
            <UIcon name="i-lucide-smartphone" class="w-5 h-5 text-text-muted dark:text-text-muted-dark" />
          </div>
          <div>
            <h2 class="text-lg font-bold text-text-primary dark:text-text-primary-dark mb-1 serif">Give Online</h2>
            <p class="text-sm text-text-secondary dark:text-text-secondary-dark leading-relaxed sans">
              Quick and secure giving through our online platform.
            </p>
          </div>
          <div class="mt-auto pt-2">
            <UButton
              v-if="settings.donate_online_url"
              as="a"
              :href="settings.donate_online_url"
              target="_blank"
              rel="noopener noreferrer"
              size="md"
              class="w-full justify-center focus-ring sans"
              trailing-icon="i-lucide-external-link"
            >
              {{ settings.donate_online_label || 'Give Online' }}
            </UButton>
            <p v-else class="text-sm text-text-muted dark:text-text-muted-dark italic sans">
              Online giving link not configured yet.
            </p>
          </div>
        </div>

        <!-- Give in Person -->
        <div class="rounded-lg border border-border dark:border-border-dark bg-surface dark:bg-surface-dark p-6 flex flex-col gap-4">
          <div class="w-10 h-10 rounded-md bg-surface-muted dark:bg-surface-hover-dark flex items-center justify-center shrink-0">
            <UIcon name="i-lucide-hands" class="w-5 h-5 text-text-muted dark:text-text-muted-dark" />
          </div>
          <div>
            <h2 class="text-lg font-bold text-text-primary dark:text-text-primary-dark mb-1 serif">Give in Person</h2>
            <p class="text-sm text-text-secondary dark:text-text-secondary-dark leading-relaxed sans">
              Drop your gift in the offering during any of our services.
            </p>
          </div>
          <div class="space-y-3 pt-1">
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">Service</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark">{{ settings.church_service_time || '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">Address</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark">{{ settings.church_address || '—' }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-xs font-medium text-text-muted dark:text-text-muted-dark uppercase tracking-wider sans">City</span>
              <span class="text-sm font-semibold text-text-primary dark:text-text-primary-dark">{{ settings.church_city || '—' }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Scripture -->
      <div class="mt-16 border-l-4 border-brand pl-6 max-w-2xl mx-auto">
        <blockquote class="text-xl sm:text-2xl font-medium text-text-primary dark:text-text-primary-dark leading-relaxed mb-3 serif">
          "Each of you should give what you have decided in your heart to give, not reluctantly or under compulsion, for God loves a cheerful giver."
        </blockquote>
        <p class="text-sm font-semibold text-brand dark:text-brand sans">2 Corinthians 9:7</p>
      </div>

      <!-- Questions note -->
      <p class="text-sm text-text-muted dark:text-text-muted-dark mt-14 text-center sans">
        Questions about giving?
        <NuxtLink
          to="/contact"
          class="font-medium text-text-secondary dark:text-text-secondary-dark hover:text-brand dark:hover:text-brand underline underline-offset-2 transition-colors focus-ring"
        >
          Contact us
        </NuxtLink>
      </p>
    </UContainer>
  </div>
</template>
