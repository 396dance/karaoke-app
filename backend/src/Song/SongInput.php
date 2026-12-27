<?php

namespace App\Song;

use App\Entity\SongStatus;
use App\Http\InvalidInputException;

/** 登録・更新で送られた内容。確かめ終わったものだけが作られる */
final readonly class SongInput
{
    private function __construct(
        public string $title,
        public string $artistName,
        public SongStatus $status,
        public ?string $memo,
    ) {
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $errors = [];
        $text = static function (string $key) use ($data, &$errors): string {
            $value = $data[$key] ?? '';
            if (!\is_string($value)) {
                $errors[$key] = '入力の形が正しくありません';

                return '';
            }

            return mb_trim($value);
        };

        $title = $text('title');
        $artistName = $text('artistName');
        $memo = $text('memo');
        $status = SongStatus::tryFrom($text('status'));

        if ('' === $title) {
            $errors['title'] ??= '曲名を入力してください';
        } elseif (mb_strlen($title) > 100) {
            $errors['title'] = '曲名は100文字までです';
        }
        if ('' === $artistName) {
            $errors['artistName'] ??= 'アーティスト名を入力してください';
        } elseif (mb_strlen($artistName) > 100) {
            $errors['artistName'] = 'アーティスト名は100文字までです';
        }
        if (mb_strlen($memo) > 1000) {
            $errors['memo'] = 'メモは1,000文字までです';
        }
        if (!$status) {
            $errors['status'] ??= '状態を選んでください';
        }

        if ($errors) {
            throw new InvalidInputException($errors);
        }

        return new self($title, $artistName, $status, '' === $memo ? null : $memo);
    }
}
