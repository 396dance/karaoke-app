<script setup lang="ts">
import { useRouter } from 'vue-router';
import { ArrowLeft } from '@lucide/vue';

const router = useRouter();
</script>

<template>
  <div class="sticky top-0 z-10 border-b border-stone-100 bg-white/90 backdrop-blur">
    <div class="flex h-14 items-center gap-2 px-4">
      <button
        type="button"
        class="flex h-11 w-11 items-center justify-center rounded-full text-stone-600 transition-colors hover:bg-stone-100 active:bg-stone-200"
        aria-label="戻る"
        @click="router.push('/songs')"
      >
        <ArrowLeft class="h-5 w-5" />
      </button>
      <p class="text-base font-bold text-stone-800">
        <slot />
      </p>
    </div>
  </div>
</template>
