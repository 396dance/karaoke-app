<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

/** エラーのときのレスポンス(設計書 6章の形) */
class ApiErrorResponse extends JsonResponse
{
    /** @param array<string, string> $fields 入力の誤りのときだけ、項目ごとのメッセージを入れる */
    public function __construct(int $status, string $code, string $message, array $fields = [])
    {
        $error = ['code' => $code, 'message' => $message];
        if ($fields) {
            $error['fields'] = $fields;
        }

        parent::__construct(['error' => $error], $status);
    }
}
