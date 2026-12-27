<script setup lang="ts">
import { computed } from 'vue';
import { Mic2 } from '@lucide/vue';

defineProps<{
  title: string;
}>();

const year = computed(() => new Date().getFullYear());
</script>

<template>
  <div class="flex min-h-screen items-center justify-center px-4 py-8">
    <div class="w-full max-w-[480px]">
      <div class="mb-8 text-center">
        <span
          class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-100 text-primary-500"
        >
          <Mic2 class="h-7 w-7" />
        </span>
        <h1 class="text-2xl font-extrabold tracking-tight text-stone-800">
          {{ title }}
        </h1>
        <slot name="subtitle" />
      </div>
      <slot />
      <p class="mt-8 text-center text-xs text-stone-400">
        © {{ year }} うたメモ
      </p>
    </div>
  </div>
</template>
