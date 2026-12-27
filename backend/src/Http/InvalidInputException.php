<?php

namespace App\Http;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** 入力の誤り。422 で、項目ごとのメッセージを返す */
class InvalidInputException extends UnprocessableEntityHttpException
{
    /** @param array<string, string> $fields 項目の名前 => メッセージ */
    public function __construct(public readonly array $fields)
    {
        parent::__construct('Invalid input: '.implode(', ', array_keys($fields)));
    }
}
