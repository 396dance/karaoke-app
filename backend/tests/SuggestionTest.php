<?php

namespace App\Tests;

/** 入力候補の API。空の検索では外部につながない */
class SuggestionTest extends ApiTestCase
{
    public function testLoginIsRequiredAndEmptySearchReturnsNothing(): void
    {
        foreach (['/api/suggestions/songs', '/api/suggestions/artists'] as $path) {
            $this->send('GET', $path.'?q=a');
            self::assertResponseStatusCodeSame(401);
        }

        $this->client->loginUser($this->createMember('テスト太郎', 'taro@example.com', 'password-taro'));
        foreach (['/api/suggestions/songs', '/api/suggestions/artists?q=%20'] as $path) {
            $this->send('GET', $path);
            self::assertResponseStatusCodeSame(200);
            self::assertSame(['items' => []], $this->json());
        }
    }
}
