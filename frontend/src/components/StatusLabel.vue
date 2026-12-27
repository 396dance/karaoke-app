<script setup lang="ts">
import type { SongStatus } from '@/api';

defineProps<{
  status: SongStatus;
}>();

const labels: Record<SongStatus, string> = {
  singable: '歌える',
  practicing: '練習中',
};

const classes: Record<SongStatus, string> = {
  singable: 'bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200',
  practicing: 'bg-amber-100 text-amber-700 ring-1 ring-amber-200',
};
</script>

<template>
  <span
    class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-bold leading-5"
    :class="classes[status]"
  >
    {{ labels[status] }}
  </span>
</template>
