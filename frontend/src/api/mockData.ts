import type { Song, SongInput, SongStatus } from './types';

interface MockSong extends Omit<Song, 'artist'> {
  artistName: string;
}

let nextId = 9;

const mockSongs: MockSong[] = [
  {
    id: 1,
    title: '星空のトレモロ',
    artistName: ' starlight 的場 ',
    status: 'singable',
    memo: 'キー -2。サビ前のブレスに注意',
    createdAt: '2026-12-10T20:00:00+09:00',
    updatedAt: '2026-12-10T20:00:00+09:00',
  },
  {
    id: 2,
    title: 'ミッドナイト・エスカレーター',
    artistName: 'ネオン教室',
    status: 'practicing',
    memo: 'ラップ部分の早口を練習中',
    createdAt: '2026-12-11T09:30:00+09:00',
    updatedAt: '2026-12-11T09:30:00+09:00',
  },
  {
    id: 3,
    title: 'はじまりの合図',
    artistName: 'アオイロ・ポケット',
    status: 'singable',
    memo: null,
    createdAt: '2026-12-12T12:00:00+09:00',
    updatedAt: '2026-12-12T12:00:00+09:00',
  },
  {
    id: 4,
    title: '雨上がりエチュード',
    artistName: '湊 ゆの',
    status: 'practicing',
    memo: 'キー +1\n低音が裏返るので朝に練習したい',
    createdAt: '2026-12-13T18:45:00+09:00',
    updatedAt: '2026-12-13T18:45:00+09:00',
  },
  {
    id: 5,
    title: 'サイダー・パレード',
    artistName: 'カクテルヶ丘ハイスクール',
    status: 'singable',
    memo: '盛り上がり曲。1番サビで跳ねる',
    createdAt: '2026-12-14T21:10:00+09:00',
    updatedAt: '2026-12-14T21:10:00+09:00',
  },
  {
    id: 6,
    title: '白いキャンバスの向こう',
    artistName: '佐伯 澄',
    status: 'practicing',
    memo: null,
    createdAt: '2026-12-15T11:20:00+09:00',
    updatedAt: '2026-12-15T11:20:00+09:00',
  },
  {
    id: 7,
    title: 'ハートビート・シグナル',
    artistName: 'ギャラクティカ・フィル',
    status: 'singable',
    memo: 'キー -3。ロングトーンは安定',
    createdAt: '2026-12-16T23:00:00+09:00',
    updatedAt: '2026-12-16T23:00:00+09:00',
  },
  {
    id: 8,
    title: '硝子細工のルフラン',
    artistName: 'ベルベット塔',
    status: 'practicing',
    memo: '間奏後の入りを練習中',
    createdAt: '2026-12-17T15:40:00+09:00',
    updatedAt: '2026-12-17T15:40:00+09:00',
  },
];

export function delay(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

export function wait300(): Promise<void> {
  return delay(300);
}

export function getMockSongs(): Song[] {
  return mockSongs.map(toSong);
}

export function findMockSong(id: number): Song | undefined {
  const song = mockSongs.find((s) => s.id === id);
  return song ? toSong(song) : undefined;
}

export function insertMockSong(input: SongInput): Song {
  const now = new Date().toISOString();
  const song: MockSong = {
    id: nextId++,
    title: input.title,
    artistName: input.artistName,
    status: input.status,
    memo: input.memo,
    createdAt: now,
    updatedAt: now,
  };
  mockSongs.unshift(song);
  return toSong(song);
}

export function updateMockSong(id: number, input: SongInput): Song | undefined {
  const song = mockSongs.find((s) => s.id === id);
  if (!song) return undefined;
  song.title = input.title;
  song.artistName = input.artistName;
  song.status = input.status;
  song.memo = input.memo;
  song.updatedAt = new Date().toISOString();
  return toSong(song);
}

export function deleteMockSong(id: number): boolean {
  const index = mockSongs.findIndex((s) => s.id === id);
  if (index === -1) return false;
  mockSongs.splice(index, 1);
  return true;
}

export function existsMockSong(title: string, artistName: string): boolean {
  return mockSongs.some((s) => s.title === title && s.artistName.trim() === artistName);
}

export function filterMockSongs(status?: SongStatus, q?: string): Song[] {
  const query = (q ?? '').trim().toLowerCase();
  return mockSongs
    .filter((s) => (status ? s.status === status : true))
    .filter((s) => {
      if (!query) return true;
      return (
        s.title.toLowerCase().includes(query) ||
        s.artistName.toLowerCase().includes(query)
      );
    })
    .sort((a, b) => b.createdAt.localeCompare(a.createdAt))
    .map(toSong);
}

function toSong(song: MockSong): Song {
  return {
    id: song.id,
    title: song.title,
    artist: { id: hashArtistId(song.artistName), name: song.artistName },
    status: song.status,
    memo: song.memo,
    createdAt: song.createdAt,
    updatedAt: song.updatedAt,
  };
}

function hashArtistId(name: string): number {
  let hash = 0;
  for (let i = 0; i < name.length; i++) {
    hash = (hash * 31 + name.charCodeAt(i)) | 0;
  }
  return Math.abs(hash);
}
