<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import FieldError from '@/components/FieldError.vue';
import { login } from '@/api';

const router = useRouter();

const email = ref('');
const password = ref('');
const busy = ref(false);
const errors = ref<{ email?: string; password?: string }>({});
const formError = ref('');

async function onSubmit(): Promise<void> {
  formError.value = '';
  const next: { email?: string; password?: string } = {};
  if (!email.value.trim()) next.email = 'メールアドレスを入力してください';
  if (!password.value) next.password = 'パスワードを入力してください';
  errors.value = next;
  if (Object.keys(next).length > 0) return;

  busy.value = true;
  try {
    await login(email.value, password.value);
    await router.push('/songs');
  } catch (e) {
    formError.value =
      e instanceof Error && e.message
        ? e.message
        : 'メールアドレスまたはパスワードが違います';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AppShell title="うたメモ">
    <template #subtitle>
      <p class="mt-2 text-sm text-stone-500">
        カラオケの持ち歌を記録しておこう
      </p>
    </template>

    <form
      class="rounded-3xl bg-white p-6 shadow-sm shadow-stone-200/60"
      novalidate
      @submit.prevent="onSubmit"
    >
      <div class="mb-5">
        <label for="email" class="mb-1.5 block text-sm font-bold text-stone-700">
          メールアドレス
        </label>
        <input
          id="email"
          v-model="email"
          type="email"
          inputmode="email"
          autocomplete="email"
          placeholder="test@example.com"
          class="block min-h-[44px] w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-[15px] text-stone-800 placeholder-stone-400 transition-colors focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-200"
          :class="{ 'border-red-300 ring-1 ring-red-200': errors.email }"
        />
        <FieldError v-if="errors.email" :message="errors.email" />
      </div>

      <div class="mb-5">
        <label for="password" class="mb-1.5 block text-sm font-bold text-stone-700">
          パスワード
        </label>
        <input
          id="password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          placeholder="••••••••"
          class="block min-h-[44px] w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-[15px] text-stone-800 placeholder-stone-400 transition-colors focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-200"
          :class="{ 'border-red-300 ring-1 ring-red-200': errors.password }"
        />
        <FieldError v-if="errors.password" :message="errors.password" />
      </div>

      <FieldError v-if="formError" :message="formError" />

      <div class="mt-6">
        <PrimaryButton :busy="busy">ログイン</PrimaryButton>
      </div>
    </form>

    <p class="mt-4 rounded-xl bg-secondary-50 px-4 py-3 text-xs leading-relaxed text-secondary-700">
      テスト用アカウント: test@example.com / password123
    </p>
  </AppShell>
</template>
