<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Trash2 } from '@lucide/vue';
import FormHeader from '@/components/FormHeader.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import FieldError from '@/components/FieldError.vue';
import SuggestInput from '@/components/SuggestInput.vue';
import type { Suggestion } from '@/components/SuggestInput.vue';
import {
  createSong,
  deleteSong,
  getSong,
  isUnauthenticated,
  suggestArtists,
  suggestSongs,
  updateSong,
  ApiError,
} from '@/api';
import type { Song, SongStatus } from '@/api';

const route = useRoute();
const router = useRouter();

const title = ref('');
const artistName = ref('');
const status = ref<SongStatus>('singable');
const memo = ref('');

const busy = ref(false);
const deleting = ref(false);
const initialLoading = ref(true);
const notFound = ref(false);
const loadError = ref('');
const errors = ref<{
  title?: string;
  artistName?: string;
  memo?: string;
  form?: string;
}>({});
const showDeleteConfirm = ref(false);

const songId = computed<number | null>(() => {
  const raw = route.params.id;
  if (typeof raw !== 'string') return null;
  const id = Number(raw);
  return Number.isInteger(id) && id > 0 ? id : null;
});

const isEdit = computed(() => songId.value !== null);

const statusOptions: { value: SongStatus; label: string; activeClass: string }[] = [
  {
    value: 'singable',
    label: '歌える',
    activeClass: 'bg-emerald-500 text-white shadow-sm',
  },
  {
    value: 'practicing',
    label: '練習中',
    activeClass: 'bg-amber-500 text-white shadow-sm',
  },
];

let leaveTimer: ReturnType<typeof setTimeout> | undefined;

onBeforeUnmount(() => {
  if (leaveTimer) clearTimeout(leaveTimer);
});

/** ログインが切れた、または曲がないときは、この画面から移る */
async function leaveIfNeeded(e: unknown): Promise<boolean> {
  if (isUnauthenticated(e)) {
    await router.replace('/login?expired=1');
    return true;
  }
  if (e instanceof ApiError && e.code === 'not_found') {
    showDeleteConfirm.value = false;
    notFound.value = true;
    leaveTimer = setTimeout(() => void router.replace('/songs'), 1500);
    return true;
  }
  return false;
}

function messageOf(e: unknown): string {
  return e instanceof ApiError ? e.message : 'エラーが発生しました。時間をおいてお試しください';
}

onMounted(async () => {
  if (!isEdit.value) {
    initialLoading.value = false;
    return;
  }
  try {
    const song: Song = await getSong(songId.value as number);
    title.value = song.title;
    artistName.value = song.artist.name;
    status.value = song.status;
    memo.value = song.memo ?? '';
  } catch (e) {
    if (await leaveIfNeeded(e)) return;
    loadError.value = messageOf(e);
  } finally {
    initialLoading.value = false;
  }
});

async function loadSongs(text: string): Promise<Suggestion[]> {
  const songs = await suggestSongs(text, artistName.value.trim());
  return songs.map((song) => ({ value: song.title, note: song.artistName }));
}

async function loadArtists(text: string): Promise<Suggestion[]> {
  return (await suggestArtists(text)).map((name) => ({ value: name }));
}

/** 曲の候補を選んだら、アーティスト名も入れる */
function onSelectSong(suggestion: Suggestion): void {
  if (suggestion.note) artistName.value = suggestion.note;
}

function validate(): boolean {
  const next: typeof errors.value = {};
  if (!title.value.trim()) next.title = '曲名を入力してください';
  else if (title.value.length > 100) next.title = '曲名は100文字までです';
  if (!artistName.value.trim()) next.artistName = 'アーティスト名を入力してください';
  else if (artistName.value.length > 100)
    next.artistName = 'アーティスト名は100文字までです';
  if (memo.value.length > 1000) next.memo = 'メモは1,000文字までです';
  errors.value = next;
  return Object.keys(next).length === 0;
}

async function onSubmit(): Promise<void> {
  if (!validate()) return;
  busy.value = true;
  try {
    const input = {
      title: title.value.trim(),
      artistName: artistName.value.trim(),
      status: status.value,
      memo: memo.value.trim() ? memo.value.trim() : null,
    };
    if (isEdit.value) {
      await updateSong(songId.value as number, input);
    } else {
      await createSong(input);
    }
    await router.push({ path: '/songs', query: { saved: '1' } });
  } catch (e) {
    if (await leaveIfNeeded(e)) return;
    const fields = e instanceof ApiError ? e.fields : {};
    errors.value = Object.keys(fields).length > 0 ? fields : { form: messageOf(e) };
  } finally {
    busy.value = false;
  }
}

function requestDelete(): void {
  showDeleteConfirm.value = true;
}

async function onDelete(): Promise<void> {
  deleting.value = true;
  try {
    await deleteSong(songId.value as number);
    await router.push({ path: '/songs', query: { deleted: '1' } });
  } catch (e) {
    if (await leaveIfNeeded(e)) return;
    showDeleteConfirm.value = false;
    errors.value = { form: messageOf(e) };
  } finally {
    deleting.value = false;
  }
}
</script>

<template>
  <div class="mx-auto flex min-h-screen w-full max-w-[480px] flex-col">
    <FormHeader>
      {{ isEdit ? '持ち歌を編集' : '持ち歌を登録' }}
    </FormHeader>

    <main class="flex-1 px-4 pb-8 pt-5">
      <div
        v-if="notFound"
        class="rounded-2xl bg-amber-50 p-4 text-sm font-bold text-amber-700"
        role="alert"
      >
        曲が見つかりませんでした。一覧へ戻ります…
      </div>

      <div
        v-else-if="loadError"
        class="rounded-2xl bg-amber-50 p-4 text-sm font-bold text-amber-700"
        role="alert"
      >
        {{ loadError }}
      </div>

      <div v-else-if="initialLoading" class="space-y-4">
        <div
          v-for="i in 4"
          :key="i"
          class="h-16 animate-pulse rounded-2xl bg-stone-200/60"
        ></div>
      </div>

      <form v-else class="space-y-5" novalidate @submit.prevent="onSubmit">
        <div>
          <label for="title" class="mb-1.5 block text-sm font-bold text-stone-700">
            曲名
            <span class="ml-1 text-xs font-normal text-primary-500">必須</span>
          </label>
          <SuggestInput
            id="title"
            v-model="title"
            placeholder="例: Lemon"
            :invalid="!!errors.title"
            :load="loadSongs"
            @select="onSelectSong"
          />
          <FieldError v-if="errors.title" :message="errors.title" />
        </div>

        <div>
          <label
            for="artist"
            class="mb-1.5 block text-sm font-bold text-stone-700"
          >
            アーティスト名
            <span class="ml-1 text-xs font-normal text-primary-500">必須</span>
          </label>
          <SuggestInput
            id="artist"
            v-model="artistName"
            placeholder="例: 米津玄師"
            :invalid="!!errors.artistName"
            :load="loadArtists"
          />
          <FieldError v-if="errors.artistName" :message="errors.artistName" />
        </div>

        <div>
          <span class="mb-1.5 block text-sm font-bold text-stone-700">
            状態
            <span class="ml-1 text-xs font-normal text-primary-500">必須</span>
          </span>
          <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="状態">
            <button
              v-for="option in statusOptions"
              :key="option.value"
              type="button"
              role="radio"
              :aria-checked="status === option.value"
              class="min-h-[44px] rounded-xl border text-sm font-bold transition-all duration-200 active:scale-[0.98]"
              :class="
                status === option.value
                  ? option.activeClass
                  : 'border-stone-200 bg-white text-stone-500 hover:bg-stone-50'
              "
              @click="status = option.value"
            >
              {{ option.label }}
            </button>
          </div>
        </div>

        <div>
          <label for="memo" class="mb-1.5 block text-sm font-bold text-stone-700">
            メモ
            <span class="ml-1 text-xs font-normal text-stone-400">任意</span>
          </label>
          <textarea
            id="memo"
            v-model="memo"
            rows="4"
            placeholder="例: キー -2"
            class="block w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-[15px] leading-relaxed text-stone-800 placeholder-stone-400 transition-colors focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-200"
            :class="{ 'border-red-300 ring-1 ring-red-200': errors.memo }"
          ></textarea>
          <p class="mt-1 text-right text-xs text-stone-400">
            {{ memo.length }} / 1,000
          </p>
          <FieldError v-if="errors.memo" :message="errors.memo" />
        </div>

        <FieldError v-if="errors.form" :message="errors.form" />

        <div class="sticky bottom-4 space-y-3 pt-2">
          <PrimaryButton :busy="busy">保存する</PrimaryButton>
          <button
            v-if="isEdit"
            type="button"
            :disabled="deleting"
            class="flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-2xl bg-stone-100 px-4 py-3 text-sm font-bold text-stone-500 transition-colors hover:bg-stone-200 active:scale-[0.98] disabled:opacity-50"
            @click="requestDelete"
          >
            <Trash2 class="h-4 w-4" />
            削除する
          </button>
        </div>
      </form>
    </main>

    <div
      v-if="showDeleteConfirm"
      class="fixed inset-0 z-30 flex items-center justify-center bg-stone-900/40 px-6"
      role="dialog"
      aria-modal="true"
      aria-label="削除の確認"
      @click.self="showDeleteConfirm = false"
    >
      <div
        class="w-full max-w-[320px] rounded-3xl bg-white p-6 text-center shadow-xl"
      >
        <p class="text-[15px] font-bold text-stone-800">
          この曲を削除しますか?
        </p>
        <div class="mt-5 grid grid-cols-2 gap-2">
          <button
            type="button"
            class="min-h-[44px] rounded-xl bg-stone-100 px-4 text-sm font-bold text-stone-600 transition-colors hover:bg-stone-200 active:scale-[0.98]"
            @click="showDeleteConfirm = false"
          >
            やめる
          </button>
          <button
            type="button"
            :disabled="deleting"
            class="min-h-[44px] rounded-xl bg-red-500 px-4 text-sm font-bold text-white transition-all hover:bg-red-600 active:scale-[0.98] disabled:opacity-50"
            @click="onDelete"
          >
            <span
              v-if="deleting"
              class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
            ></span>
            <span v-else>削除する</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
