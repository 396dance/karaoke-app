<script setup lang="ts">
defineProps<{
  message: string;
}>();
</script>

<template>
  <p
    role="alert"
    class="mt-1.5 text-sm font-medium text-red-600"
  >
    {{ message }}
  </p>
</template>
