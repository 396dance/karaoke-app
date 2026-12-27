<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  busy?: boolean;
}>();

const classes = computed(() => [
  'min-h-[44px] w-full rounded-2xl px-4 py-3 text-[15px] font-bold transition-all duration-200',
  'focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2',
  props.busy
    ? 'cursor-not-allowed bg-primary-200 text-white'
    : 'bg-primary-500 text-white shadow-sm shadow-primary-200 hover:bg-primary-600 active:scale-[0.98]',
]);
</script>

<template>
  <button type="submit" :class="classes" :disabled="busy">
    <span v-if="busy" class="inline-flex items-center justify-center gap-2">
      <span
        class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
      ></span>
      <span>処理中…</span>
    </span>
    <span v-else class="inline-flex items-center justify-center gap-2">
      <slot />
    </span>
  </button>
</template>
