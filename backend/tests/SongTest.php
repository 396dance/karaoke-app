<?php

namespace App\Tests;

use App\Entity\Member;
use App\Repository\ArtistRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** 持ち歌(A-05〜A-09) */
class SongTest extends ApiTestCase
{
    private Member $taro;
    private Member $hanako;

    protected function setUp(): void
    {
        parent::setUp();
        $this->taro = $this->createMember('テスト太郎', 'taro@example.com', 'password-taro');
        $this->hanako = $this->createMember('テスト花子', 'hanako@example.com', 'password-hanako');
        $this->client->loginUser($this->taro);
    }

    public function testCreateAndShow(): void
    {
        $this->send('POST', '/api/songs', ['title' => ' テストの歌　', 'artistName' => ' テストバンド ', 'status' => 'singable', 'memo' => 'キー -2']);
        self::assertResponseStatusCodeSame(201);
        $song = $this->json();
        self::assertSame(['id', 'title', 'artist', 'status', 'memo', 'createdAt', 'updatedAt'], array_keys($song));
        self::assertSame('テストの歌', $song['title']);
        self::assertSame('テストバンド', $song['artist']['name']);
        self::assertStringEndsWith('+09:00', $song['createdAt']);

        $this->send('GET', '/api/songs/'.$song['id']);
        self::assertResponseStatusCodeSame(200);
        self::assertSame($song, $this->json());
    }

    public function testSongsOfSameArtistShareOneArtist(): void
    {
        $first = $this->createSong('曲1', 'テストバンド');
        $second = $this->createSong('曲2', 'テストバンド');
        self::assertSame($first['artist']['id'], $second['artist']['id']);
    }

    public function testListIsSortedAndFiltered(): void
    {
        $this->createSong('Bの歌', 'Zバンド');
        $this->createSong('Aの歌', 'Zバンド', 'practicing');
        $this->createSong('Cの歌', 'Aバンド');

        self::assertSame(['Cの歌', 'Aの歌', 'Bの歌'], $this->titles());
        self::assertSame(3, $this->json()['total']);
        self::assertSame(['Aの歌'], $this->titles('status=practicing'));
        self::assertSame(['Aの歌', 'Bの歌'], $this->titles('q=zバンド'));
        self::assertSame(['Bの歌'], $this->titles('status=singable&q=zバンド'));

        $this->send('GET', '/api/songs?status=unknown');
        self::assertResponseStatusCodeSame(422);
    }

    /** 検索では、大文字と小文字、ひらがなとカタカナ、全角と半角の違いを気にしない。% や _ はふつうの文字として扱う */
    #[DataProvider('searches')]
    public function testSearch(string $text, bool $found): void
    {
        $this->createSong('ハナの100%LOVE', 'テスト');
        self::assertSame($found ? ['ハナの100%LOVE'] : [], $this->titles('q='.urlencode($text)));
    }

    /** @return iterable<array{string, bool}> */
    public static function searches(): iterable
    {
        yield ['love', true];
        yield ['はな', true];
        yield ['ＬＯＶＥ', true];
        yield ['100%', true];
        yield ['バナ', false];
        yield ['1%0', false];
        yield ['_ナ', false];
        yield ["' OR 1=1 -- ", false];
    }

    public function testUpdate(): void
    {
        $song = $this->createSong('前の曲名', 'テストバンド');
        $this->send('PUT', '/api/songs/'.$song['id'], ['title' => '新しい曲名', 'artistName' => 'テストバンド', 'status' => 'practicing', 'memo' => '']);
        self::assertResponseStatusCodeSame(200);
        $updated = $this->json();
        self::assertSame(['新しい曲名', 'practicing', null], [$updated['title'], $updated['status'], $updated['memo']]);
        self::assertSame($song['artist'], $updated['artist']);
    }

    public function testArtistWithoutSongsIsRemoved(): void
    {
        $artists = static::getContainer()->get(ArtistRepository::class);
        $first = $this->createSong('曲1', '前のバンド');
        $second = $this->createSong('曲2', '前のバンド');

        $this->send('PUT', '/api/songs/'.$first['id'], ['title' => '曲1', 'artistName' => '新しいバンド', 'status' => 'singable']);
        self::assertResponseStatusCodeSame(200);
        self::assertSame(2, $artists->count());

        $this->send('DELETE', '/api/songs/'.$second['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['新しいバンド'], array_map(fn ($artist) => $artist->getName(), $artists->findAll()));

        $this->send('GET', '/api/songs/'.$second['id']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testDuplicateIsRejected(): void
    {
        $this->createSong('ハハ', 'テストバンド');
        $other = $this->createSong('ババ', 'テストバンド');
        $this->createSong('ハハ', '別のバンド');
        $duplicate = ['title' => 'ハハ', 'artistName' => 'テストバンド', 'status' => 'singable'];

        $this->send('POST', '/api/songs', $duplicate);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['title' => 'この曲はすでに登録されています'], $this->json()['error']['fields']);

        $this->send('PUT', '/api/songs/'.$other['id'], $duplicate);
        self::assertResponseStatusCodeSame(422);
        self::assertCount(3, $this->titles());
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $fields
     */
    #[DataProvider('invalidInputs')]
    public function testInvalidInput(array $data, array $fields): void
    {
        $this->send('POST', '/api/songs', $data);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation_failed', $this->json()['error']['code']);
        self::assertEqualsCanonicalizing($fields, array_keys($this->json()['error']['fields']));
        self::assertSame([], $this->titles());
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>}> */
    public static function invalidInputs(): iterable
    {
        $valid = ['title' => 'a', 'artistName' => 'b', 'status' => 'singable', 'memo' => null];
        yield 'empty' => [[], ['title', 'artistName', 'status']];
        yield 'spaces' => [['title' => '　 ', 'artistName' => ' '] + $valid, ['title', 'artistName']];
        yield 'too long' => [['title' => str_repeat('あ', 101), 'artistName' => str_repeat('あ', 101), 'memo' => str_repeat('あ', 1001)] + $valid, ['title', 'artistName', 'memo']];
        yield 'wrong type' => [['title' => ['a'], 'status' => 1] + $valid, ['title', 'status']];
        yield 'unknown status' => [['status' => 'unknown'] + $valid, ['status']];
    }

    public function testMaximumLengthIsAccepted(): void
    {
        $this->send('POST', '/api/songs', ['title' => str_repeat('🎤', 100), 'artistName' => str_repeat('あ', 100), 'status' => 'singable', 'memo' => str_repeat('🎤', 1000)]);
        self::assertResponseStatusCodeSame(201);
    }

    public function testSongsOfOtherMembersAreHidden(): void
    {
        $song = $this->createSong('太郎の曲', 'テストバンド');
        $input = ['title' => '書きかえ', 'artistName' => 'テストバンド', 'status' => 'practicing'];

        $this->client->loginUser($this->hanako);
        self::assertSame([], $this->titles());
        self::assertSame([], $this->titles('q=太郎'));
        foreach ([['GET', null], ['PUT', $input], ['DELETE', null]] as [$method, $data]) {
            $this->send($method, '/api/songs/'.$song['id'], $data);
            self::assertResponseStatusCodeSame(404, $method);
        }

        // 同じ曲名とアーティスト名でも、花子には花子のデータができる
        $own = $this->createSong('太郎の曲', 'テストバンド');
        self::assertNotSame($song['artist']['id'], $own['artist']['id']);

        $this->client->loginUser($this->taro);
        $this->send('GET', '/api/songs/'.$song['id']);
        self::assertSame($song, $this->json());
    }

    public function testLoginIsRequired(): void
    {
        $this->send('POST', '/api/logout');
        foreach ([['GET', '/api/songs'], ['POST', '/api/songs'], ['GET', '/api/songs/1'], ['PUT', '/api/songs/1'], ['DELETE', '/api/songs/1']] as [$method, $path]) {
            $this->send($method, $path, 'GET' === $method ? null : []);
            self::assertResponseStatusCodeSame(401, "$method $path");
        }
    }

    /** @return array<string, mixed> */
    private function createSong(string $title, string $artistName, string $status = 'singable'): array
    {
        $this->send('POST', '/api/songs', ['title' => $title, 'artistName' => $artistName, 'status' => $status]);
        self::assertResponseStatusCodeSame(201);

        return $this->json();
    }

    /** @return list<string> */
    private function titles(string $query = ''): array
    {
        $this->send('GET', '/api/songs?'.$query);
        self::assertResponseStatusCodeSame(200);

        return array_column($this->json()['items'], 'title');
    }
}
