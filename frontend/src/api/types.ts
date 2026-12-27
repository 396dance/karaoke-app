export type SongStatus = 'singable' | 'practicing';

export interface Artist {
  id: number;
  name: string;
}

export interface Song {
  id: number;
  title: string;
  artist: Artist;
  status: SongStatus;
  memo: string | null;
  createdAt: string;
  updatedAt: string;
}

export interface SongInput {
  title: string;
  artistName: string;
  status: SongStatus;
  memo: string | null;
}

export interface Me {
  id: number;
  name: string;
  email: string;
}

export interface ListSongsResult {
  items: Song[];
  total: number;
}

export interface ListSongsQuery {
  status?: SongStatus;
  q?: string;
}

export class ApiError extends Error {
  constructor(
    message: string,
    /** エラーの種類(設計書 6章の code) */
    readonly code = '',
  ) {
    super(message);
  }
}

export function isSongStatus(value: unknown): value is SongStatus {
  return value === 'singable' || value === 'practicing';
}
