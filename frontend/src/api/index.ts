import type {
  ListSongsQuery,
  ListSongsResult,
  Me,
  Song,
  SongInput,
  SongStatus,
} from './types';
import { ApiError } from './types';
import { request } from './client';
import {
  deleteMockSong,
  existsMockSong,
  filterMockSongs,
  findMockSong,
  getMockSongs,
  insertMockSong,
  updateMockSong,
  wait300,
} from './mockData';

// null は「まだサーバーに確かめていない」
let loggedIn: boolean | null = null;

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
    if (!(e instanceof ApiError && e.code === 'unauthenticated')) throw e;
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
    } catch (e) {
      // 通信の失敗などのときは覚えずに、次にもう一度確かめる
      if (!(e instanceof ApiError && e.code === 'unauthenticated')) return false;
      loggedIn = false;
    }
  }
  return loggedIn;
}

// ここから下の持ち歌の処理は、まだ仮データで動いている

export async function listSongs(query: ListSongsQuery = {}): Promise<ListSongsResult> {
  await wait300();
  if (!loggedIn) throw new ApiError('ログインしていません');
  const items = filterMockSongs(query.status, query.q);
  return { items, total: items.length };
}

export async function getSong(id: number): Promise<Song> {
  await wait300();
  if (!loggedIn) throw new ApiError('ログインしていません');
  const song = findMockSong(id);
  if (!song) throw new ApiError('曲が見つかりませんでした');
  return song;
}

export async function createSong(input: SongInput): Promise<Song> {
  await wait300();
  if (!loggedIn) throw new ApiError('ログインしていません');
  const artistName = input.artistName.trim();
  if (existsMockSong(input.title, artistName)) {
    throw new ApiError('この曲はすでに登録されています');
  }
  return insertMockSong({ ...input, artistName });
}

export async function updateSong(
  id: number,
  input: SongInput,
): Promise<Song> {
  await wait300();
  if (!loggedIn) throw new ApiError('ログインしていません');
  const artistName = input.artistName.trim();
  const duplicated = getMockSongs().some(
    (s) => s.id !== id && s.title === input.title && s.artist.name === artistName,
  );
  if (duplicated) {
    throw new ApiError('この曲はすでに登録されています');
  }
  const song = updateMockSong(id, { ...input, artistName });
  if (!song) throw new ApiError('曲が見つかりませんでした');
  return song;
}

export async function deleteSong(id: number): Promise<void> {
  await wait300();
  if (!loggedIn) throw new ApiError('ログインしていません');
  deleteMockSong(id);
}

export type { Song, SongInput, SongStatus, Me, ListSongsResult, ListSongsQuery };
export { ApiError };
