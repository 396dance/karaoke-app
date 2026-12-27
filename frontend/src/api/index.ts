import type {
  ListSongsQuery,
  ListSongsResult,
  Me,
  Song,
  SongInput,
  SongStatus,
  SongSuggestion,
} from './types';
import { ApiError } from './types';
import { request as send } from './client';

// null は「まだサーバーに確かめていない」
let loggedIn: boolean | null = null;

async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
  try {
    return await send<T>(method, path, body);
  } catch (e) {
    if (isUnauthenticated(e)) loggedIn = false;
    throw e;
  }
}

/** ログインしていない、またはログインが切れたときのエラーか */
export function isUnauthenticated(e: unknown): boolean {
  return e instanceof ApiError && e.code === 'unauthenticated';
}

export async function login(email: string, password: string): Promise<Me> {
  const me = await request<Me>('POST', '/login', { email, password });
  loggedIn = true;
  return me;
}

export async function logout(): Promise<void> {
  try {
    await request<void>('POST', '/logout');
  } catch (e) {
    // すでにログインが切れているなら、ログアウトできたのと同じ
    if (!isUnauthenticated(e)) throw e;
  }
  loggedIn = false;
}

export function getMe(): Promise<Me> {
  return request<Me>('GET', '/me');
}

/** ログイン中か確かめる。ページを読み込んだ最初の1回だけサーバーに聞く */
export async function checkLoggedIn(): Promise<boolean> {
  if (loggedIn === null) {
    try {
      await getMe();
      loggedIn = true;
    } catch {
      // 通信の失敗などのときは loggedIn を null のままにして、次にもう一度確かめる
      return false;
    }
  }
  return loggedIn;
}

export function listSongs(query: ListSongsQuery = {}): Promise<ListSongsResult> {
  const params = new URLSearchParams();
  if (query.status) params.set('status', query.status);
  if (query.q) params.set('q', query.q);
  const text = params.toString();
  return request<ListSongsResult>('GET', text ? `/songs?${text}` : '/songs');
}

export function getSong(id: number): Promise<Song> {
  return request<Song>('GET', `/songs/${id}`);
}

export function createSong(input: SongInput): Promise<Song> {
  return request<Song>('POST', '/songs', input);
}

export function updateSong(id: number, input: SongInput): Promise<Song> {
  return request<Song>('PUT', `/songs/${id}`, input);
}

export function deleteSong(id: number): Promise<void> {
  return request<void>('DELETE', `/songs/${id}`);
}

/** 実在する曲の候補を探す。アーティスト名が入力済みなら、その人の曲を先に出す */
export async function suggestSongs(q: string, artistName: string): Promise<SongSuggestion[]> {
  const params = new URLSearchParams({ q, artistName });
  return (await request<{ items: SongSuggestion[] }>('GET', `/suggestions/songs?${params}`)).items;
}

/** 実在するアーティスト名の候補を探す */
export async function suggestArtists(q: string): Promise<string[]> {
  const params = new URLSearchParams({ q });
  const { items } = await request<{ items: { name: string }[] }>('GET', `/suggestions/artists?${params}`);
  return items.map((item) => item.name);
}

export type { SongSuggestion };
export type { Song, SongInput, SongStatus, Me, ListSongsResult, ListSongsQuery };
export { ApiError };
