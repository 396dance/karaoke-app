<script lang="ts">
export interface Suggestion {
  /** 選んだときに入力欄に入る文字 */
  value: string;
  /** 候補の横に出す補足(曲のアーティスト名など) */
  note?: string;
}
</script>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{
  id: string;
  placeholder: string;
  invalid: boolean;
  /** 入力された文字から候補を探す */
  load: (text: string) => Promise<Suggestion[]>;
}>();

const emit = defineEmits<{ select: [suggestion: Suggestion] }>();
const model = defineModel<string>({ required: true });

const suggestions = ref<Suggestion[]>([]);
const activeIndex = ref(-1);
const isOpen = computed(() => suggestions.value.length > 0);
const listId = computed(() => `${props.id}-suggestions`);

let timer: ReturnType<typeof setTimeout> | undefined;
// 何番目の検索か。あとから始めた検索があれば、前の結果は使わない
let latest = 0;

function close(): void {
  clearTimeout(timer);
  latest++;
  suggestions.value = [];
  activeIndex.value = -1;
}

onBeforeUnmount(close);

// v-model は日本語の変換が終わるまで動かないので、変換中も候補を出すために input を使う
function onInput(event: Event): void {
  const text = (event.target as HTMLInputElement).value;
  model.value = text;

  clearTimeout(timer);
  const current = ++latest;
  const query = toQuery(text);
  if (!query) {
    close();
    return;
  }
  timer = setTimeout(async () => {
    // 候補が出なくても手で入力できるので、失敗してもエラーは出さない
    const found = await props.load(query).catch(() => []);
    if (current !== latest) return;
    suggestions.value = found;
    activeIndex.value = -1;
  }, 400);
}

/** 検索に使う文字。短すぎるときは空にする */
function toQuery(text: string): string {
  // 「れm」のような、ローマ字入力の途中の文字は除く
  const query = text.trim().replace(/([ぁ-んァ-ヶー一-龠])[a-zａ-ｚ]{1,2}$/u, '$1');
  return query.length >= 2 || /[一-龠]/u.test(query) ? query : '';
}

function select(suggestion: Suggestion): void {
  model.value = suggestion.value;
  emit('select', suggestion);
  close();
}

function onKeydown(event: KeyboardEvent): void {
  // 日本語の変換中のキーは、変換の操作に使う
  if (!isOpen.value || event.isComposing) return;
  const count = suggestions.value.length;
  if (event.key === 'ArrowDown') {
    activeIndex.value = (activeIndex.value + 1) % count;
  } else if (event.key === 'ArrowUp') {
    activeIndex.value = activeIndex.value <= 0 ? count - 1 : activeIndex.value - 1;
  } else if (event.key === 'Enter' && activeIndex.value >= 0) {
    select(suggestions.value[activeIndex.value]);
  } else if (event.key === 'Escape') {
    close();
  } else {
    return;
  }
  event.preventDefault();
}
</script>

<template>
  <div class="relative">
    <input
      :id="id"
      :value="model"
      type="text"
      maxlength="100"
      autocomplete="off"
      role="combobox"
      aria-autocomplete="list"
      :aria-expanded="isOpen"
      :aria-controls="listId"
      :aria-activedescendant="activeIndex >= 0 ? `${listId}-${activeIndex}` : undefined"
      :placeholder="placeholder"
      class="block min-h-[44px] w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-[15px] text-stone-800 placeholder-stone-400 transition-colors focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-200"
      :class="{ 'border-red-300 ring-1 ring-red-200': invalid }"
      @input="onInput"
      @keydown="onKeydown"
      @blur="close"
    />
    <div
      v-if="isOpen"
      class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-stone-200 bg-white py-1 shadow-lg"
      @mousedown.prevent
    >
      <ul :id="listId" role="listbox" aria-label="候補">
        <li
          v-for="(suggestion, index) in suggestions"
          :id="`${listId}-${index}`"
          :key="index"
          role="option"
          :aria-selected="index === activeIndex"
          class="flex min-h-[44px] cursor-pointer flex-col justify-center px-4 py-1.5 hover:bg-primary-50 active:bg-primary-100"
          :class="{ 'bg-primary-50': index === activeIndex }"
          @click="select(suggestion)"
        >
          <span class="truncate text-sm font-bold text-stone-800">{{ suggestion.value }}</span>
          <span v-if="suggestion.note" class="truncate text-xs text-stone-500">{{ suggestion.note }}</span>
        </li>
      </ul>
      <p class="px-4 py-1 text-right text-[11px] text-stone-400">iTunes の検索結果</p>
    </div>
  </div>
</template>
