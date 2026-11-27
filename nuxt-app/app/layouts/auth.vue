<script setup lang="ts">
useHead({
  link: [
    { rel: "preconnect", href: "https://fonts.googleapis.com" },
    {
      rel: "stylesheet",
      href: "https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap",
    },
  ],
});
</script>

<template>
  <div class="min-h-screen flex bg-surface dark:bg-surface-dark">
    <!-- Left panel: branding -->
    <div
      class="hidden lg:flex lg:w-[44%] xl:w-[40%] relative flex-col items-center justify-between overflow-hidden bg-surface dark:bg-surface-dark"
    >
      <!-- Center content -->
      <div
        class="relative z-10 flex flex-col items-center text-center px-12 mt-auto mb-auto"
      >
        <!-- Cross -->
        <svg
          class="mb-10 text-brand"
          width="36"
          height="48"
          viewBox="0 0 36 48"
          fill="none"
        >
          <rect
            x="13"
            y="0"
            width="10"
            height="48"
            rx="1.5"
            fill="currentColor"
            opacity="0.75"
          />
          <rect
            x="0"
            y="14"
            width="36"
            height="10"
            rx="1.5"
            fill="currentColor"
            opacity="0.75"
          />
        </svg>

        <LogoComponent class="h-8 w-auto mb-7 opacity-90" />

        <h1
          class="text-text-primary text-[2.6rem] font-medium leading-tight mb-4 serif"
        >
          Jesus Saves You Church
        </h1>

        <!-- Golden rule -->
        <div class="flex items-center gap-2 mb-4">
          <div class="h-px w-10 bg-brand opacity-60" />
          <div class="w-1 h-1 rounded-full bg-brand opacity-60" />
          <div class="h-px w-10 bg-brand opacity-60" />
        </div>

        <p
          class="text-text-muted text-[0.7rem] tracking-[0.18em] uppercase sans"
        >
          Where faith meets community
        </p>
      </div>

      <!-- Bottom scripture -->
      <div class="relative z-10 pb-10 px-12 text-center">
        <p class="text-text-muted/50 text-sm italic serif">
          "I am the way, the truth, and the life."
        </p>
        <p
          class="text-text-muted/40 text-[0.65rem] mt-1.5 tracking-[0.12em] uppercase sans"
        >
          John 14:6
        </p>
      </div>
    </div>

    <!-- Right panel: form slot -->
    <div
      class="flex-1 flex flex-col items-center justify-center bg-surface-muted dark:bg-surface-muted-dark px-6 py-12 lg:px-16"
    >
      <!-- Mobile header -->
      <div class="lg:hidden flex flex-col items-center mb-10">
        <div class="mb-3 p-2.5 rounded-xl bg-surface dark:bg-surface-dark">
          <LogoComponent class="h-7 w-auto" />
        </div>
        <p
          class="text-text-primary dark:text-text-primary-dark text-xl font-medium serif"
        >
          Jesus Saves You
        </p>
      </div>

      <slot />
    </div>
  </div>
</template>

<style scoped>
.serif {
  font-family: "Cormorant Garamond", serif;
}
.sans {
  font-family: "DM Sans", sans-serif;
}
</style>
