<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ChevronDown, LogOut, Mic2, Plus, Search } from '@lucide/vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { isUnauthenticated, listSongs, logout, ApiError } from '@/api';
import type { Song, SongStatus } from '@/api';

const router = useRouter();
const route = useRoute();

type Tab = 'all' | SongStatus;

const tabs: { value: Tab; label: string }[] = [
  { value: 'all', label: 'すべて' },
  { value: 'singable', label: '歌える' },
  { value: 'practicing', label: '練習中' },
];

interface ArtistGroup {
  name: string;
  songs: Song[];
}

const songs = ref<Song[]>([]);
const total = ref(0);
const loading = ref(true);
const loadError = ref('');
const busy = ref(false);
const activeTab = ref<Tab>('all');
const searchInput = ref('');
const query = ref('');
const toast = ref('');
const collapsedArtists = ref<Set<string>>(new Set());

const artistGroups = computed<ArtistGroup[]>(() => {
  const map = new Map<string, Song[]>();
  for (const song of songs.value) {
    const name = song.artist.name;
    const list = map.get(name);
    if (list) list.push(song);
    else map.set(name, [song]);
  }
  return [...map.entries()]
    .sort(([a], [b]) => a.localeCompare(b, 'ja'))
    .map(([name, list]) => ({
      name,
      songs: [...list].sort((a, b) => a.title.localeCompare(b.title, 'ja')),
    }));
});

function isCollapsed(name: string): boolean {
  return collapsedArtists.value.has(name);
}

function toggleArtist(name: string): void {
  const next = new Set(collapsedArtists.value);
  if (next.has(name)) next.delete(name);
  else next.add(name);
  collapsedArtists.value = next;
}

function openAllArtists(): void {
  collapsedArtists.value = new Set();
}

function collapseAllArtists(): void {
  collapsedArtists.value = new Set(artistGroups.value.map((g) => g.name));
}

let toastTimer: ReturnType<typeof setTimeout> | undefined;

onBeforeUnmount(() => {
  if (toastTimer) clearTimeout(toastTimer);
  if (debounceTimer) clearTimeout(debounceTimer);
  latestFetch++;
});

function showToast(message: string): void {
  toast.value = message;
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toast.value = '';
  }, 2000);
}

onMounted(() => {
  if (route.query.saved === '1') showToast('保存しました');
  else if (route.query.deleted === '1') showToast('削除しました');
  else return;
  // 再読み込みしたときに、もう一度表示しないようにする
  void router.replace({ query: {} });
});

let debounceTimer: ReturnType<typeof setTimeout> | undefined;

watch(searchInput, (value) => {
  if (debounceTimer) clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    query.value = value.trim();
  }, 300);
});

// 何番目の取得か。あとから始めた取得があれば、前の結果は使わない
let latestFetch = 0;

async function fetchSongs(): Promise<void> {
  const current = ++latestFetch;
  loading.value = true;
  loadError.value = '';
  try {
    const status = activeTab.value === 'all' ? undefined : activeTab.value;
    const result = await listSongs({ status, q: query.value });
    if (current !== latestFetch) return;
    songs.value = result.items;
    total.value = result.total;
    if (query.value.trim()) openAllArtists();
    else collapseAllArtists();
  } catch (e) {
    if (current !== latestFetch) return;
    if (isUnauthenticated(e)) {
      await router.replace('/login?expired=1');
      return;
    }
    songs.value = [];
    total.value = 0;
    loadError.value =
      e instanceof ApiError ? e.message : 'エラーが発生しました。時間をおいてお試しください';
  } finally {
    if (current === latestFetch) loading.value = false;
  }
}

onMounted(fetchSongs);

watch([activeTab, query], () => {
  void fetchSongs();
});

function firstMemoLine(memo: string | null): string {
  if (!memo) return '';
  return memo.split('\n')[0];
}

async function onLogout(): Promise<void> {
  busy.value = true;
  try {
    await logout();
    await router.replace('/login');
  } catch (e) {
    showToast(e instanceof ApiError ? e.message : 'ログアウトできませんでした');
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div class="mx-auto min-h-screen w-full max-w-[480px] pb-24">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 translate-y-2"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0"
    >
      <div
        v-if="toast"
        class="fixed inset-x-0 bottom-20 z-30 flex justify-center px-4"
      >
        <p
          role="status"
          class="rounded-full bg-stone-800/90 px-5 py-2.5 text-sm font-bold text-white shadow-lg"
        >
          {{ toast }}
        </p>
      </div>
    </Transition>
    <header
      class="sticky top-0 z-10 border-b border-stone-100 bg-white/90 backdrop-blur"
    >
      <div class="flex h-14 items-center justify-between px-4">
        <div class="flex items-center gap-2">
          <span
            class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary-100 text-primary-500"
          >
            <Mic2 class="h-4 w-4" />
          </span>
          <h1 class="text-lg font-extrabold tracking-tight text-stone-800">
            うたメモ
          </h1>
        </div>
        <button
          type="button"
          :disabled="busy"
          class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full px-3 text-sm font-bold text-stone-500 transition-colors hover:bg-stone-100 hover:text-stone-700 active:bg-stone-200 disabled:opacity-50"
          @click="onLogout"
        >
          <span
            v-if="busy"
            class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-stone-300 border-t-stone-500"
          ></span>
          <LogOut v-else class="h-4 w-4" />
          ログアウト
        </button>
      </div>
    </header>

    <main class="px-4">
      <div class="sticky top-14 z-[5] -mx-4 bg-surface/95 px-4 pb-3 pt-4 backdrop-blur">
        <label class="relative block">
          <span class="sr-only">曲名かアーティスト名で探す</span>
          <Search
            class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400"
          />
          <input
            v-model="searchInput"
            type="search"
            placeholder="曲名・アーティスト名で探す"
            class="block min-h-[44px] w-full rounded-xl border border-stone-200 bg-white pl-10 pr-4 text-[15px] text-stone-800 placeholder-stone-400 shadow-sm transition-colors focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200"
          />
        </label>

        <div
          class="mt-3 flex rounded-xl bg-stone-100 p-1"
          role="tablist"
          aria-label="持ち歌の絞り込み"
        >
          <button
            v-for="tab in tabs"
            :key="tab.value"
            type="button"
            role="tab"
            :aria-selected="activeTab === tab.value"
            class="min-h-[36px] flex-1 rounded-lg px-2 text-sm font-bold transition-all duration-200"
            :class="
              activeTab === tab.value
                ? 'bg-white text-primary-600 shadow-sm'
                : 'text-stone-500 hover:text-stone-700'
            "
            @click="activeTab = tab.value"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <p v-if="!loadError" class="mb-3 text-sm font-bold text-stone-500">{{ total }}曲</p>

      <div v-if="loading" class="space-y-3">
        <div
          v-for="i in 4"
          :key="i"
          class="h-20 animate-pulse rounded-2xl bg-stone-200/60"
        ></div>
      </div>

      <div v-else-if="loadError" class="py-16 text-center" role="alert">
        <p class="text-sm font-bold text-stone-500">{{ loadError }}</p>
        <button
          type="button"
          class="mt-4 min-h-[44px] rounded-2xl bg-stone-100 px-6 text-sm font-bold text-stone-600 transition-colors hover:bg-stone-200 active:scale-[0.98]"
          @click="fetchSongs"
        >
          もう一度読み込む
        </button>
      </div>

      <div v-else-if="songs.length === 0" class="py-16 text-center">
        <template v-if="query || activeTab !== 'all'">
          <p class="text-sm font-bold text-stone-500">見つかりませんでした</p>
          <p class="mt-1 text-xs text-stone-400">別の言葉で探してみてください</p>
        </template>
        <template v-else>
          <p class="text-sm font-bold text-stone-500">
            まだ持ち歌がありません。
          </p>
          <p class="mt-1 text-xs text-stone-400">
            右下の + から登録しましょう
          </p>
        </template>
      </div>

      <ul v-else class="space-y-2">
        <li v-for="group in artistGroups" :key="group.name">
          <button
            type="button"
            class="flex min-h-[44px] w-full items-center justify-between rounded-xl px-2 py-2 text-left transition-colors hover:bg-primary-50/60 active:bg-primary-100/60"
            :aria-expanded="!isCollapsed(group.name)"
            @click="toggleArtist(group.name)"
          >
            <span class="min-w-0 truncate text-sm font-extrabold text-stone-700">
              {{ group.name }}
              <span class="ml-1.5 text-xs font-bold text-primary-600">
                {{ group.songs.length }}曲
              </span>
            </span>
            <ChevronDown
              class="h-4 w-4 shrink-0 text-stone-400 transition-transform duration-200"
              :class="isCollapsed(group.name) ? '' : 'rotate-180'"
            />
          </button>
          <ul v-show="!isCollapsed(group.name)" class="space-y-2 pb-1">
            <li v-for="song in group.songs" :key="song.id">
              <button
                type="button"
                class="block w-full rounded-2xl bg-white p-4 text-left shadow-sm shadow-stone-200/60 ring-1 ring-stone-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md active:scale-[0.99]"
                @click="router.push(`/songs/${song.id}/edit`)"
              >
                <div class="flex items-start justify-between gap-3">
                  <p class="min-w-0 truncate text-[15px] font-bold text-stone-800">
                    {{ song.title }}
                  </p>
                  <StatusLabel :status="song.status" />
                </div>
                <p v-if="song.memo" class="mt-2 truncate text-xs text-stone-400">
                  {{ firstMemoLine(song.memo) }}
                </p>
              </button>
            </li>
          </ul>
        </li>
      </ul>
    </main>

    <div class="pointer-events-none fixed inset-x-0 bottom-6 z-20 flex justify-end px-4">
      <button
        type="button"
        aria-label="持ち歌を登録する"
        class="pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary-500 text-white shadow-lg shadow-primary-300 transition-all duration-200 hover:bg-primary-600 active:scale-95"
        @click="router.push('/songs/new')"
      >
        <Plus class="h-7 w-7" />
      </button>
    </div>
  </div>
</template>
