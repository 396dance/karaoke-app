import type {
  ListSongsQuery,
  ListSongsResult,
  Me,
  Song,
  SongInput,
  SongStatus,
} from './types';
import { ApiError } from './types';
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

const TEST_EMAIL = 'test@example.com';
const TEST_PASSWORD = 'password123';

let loggedIn = false;
const me: Me = { id: 1, name: 'テスト太郎', email: TEST_EMAIL };

export async function login(email: string, password: string): Promise<Me> {
  await wait300();
  if (email.trim().toLowerCase() === TEST_EMAIL && password === TEST_PASSWORD) {
    loggedIn = true;
    return { ...me };
  }
  throw new ApiError('メールアドレスまたはパスワードが違います');
}

export async function logout(): Promise<void> {
  await wait300();
  loggedIn = false;
}

export async function getMe(): Promise<Me> {
  await wait300();
  if (!loggedIn) throw new ApiError('ログインしていません');
  return { ...me };
}

export function isLoggedIn(): boolean {
  return loggedIn;
}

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
