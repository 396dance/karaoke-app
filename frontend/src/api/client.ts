import { ApiError } from './types';

/** API を呼ぶ。失敗したときは、画面に出せるメッセージの入った ApiError を投げる */
export async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
  let response: Response;
  try {
    response = await fetch(`/api${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    });
  } catch {
    throw new ApiError('通信できませんでした。電波の良い場所でお試しください', 'network_error');
  }

  if (response.status === 204) return undefined as T;

  const data = await response.json().catch(() => null);
  if (!response.ok || data === null) {
    throw new ApiError(
      data?.error?.message ?? 'エラーが発生しました。時間をおいてお試しください',
      data?.error?.code ?? 'server_error',
      data?.error?.fields,
    );
  }
  return data as T;
}
