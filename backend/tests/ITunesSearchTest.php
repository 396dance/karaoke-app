<?php

namespace App\Tests;

use App\Suggestion\ITunesSearch;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

/** 入力候補(A-11、A-12)。テストでは本物の iTunes につながず、作り物の返事を使う */
class ITunesSearchTest extends TestCase
{
    private MockHttpClient $httpClient;

    public function testSongs(): void
    {
        $search = $this->search($this->results(
            ['別の曲', 'テストバンド'],
            ['さくらの歌', 'テストバンド'],
            ['さくらの歌', 'テストバンド'],
            ['サクラ', '別のバンド'],
            ['さくらの歌 (カラオケ)', 'テストバンド'],
            ['さくらの歌', 'オルゴール工房'],
            [str_repeat('さくら', 40), 'テストバンド'],
        ));

        self::assertSame([
            ['title' => '別の曲', 'artistName' => 'テストバンド'],
            ['title' => 'さくらの歌', 'artistName' => 'テストバンド'],
            ['title' => 'サクラ', 'artistName' => '別のバンド'],
        ], $search->songs('さくら'));
    }

    public function testAlphabetSearchPutsMatchingTitlesFirst(): void
    {
        $search = $this->search($this->results(['別の曲', 'Lemo'], ['Lemon', 'テストバンド']));
        self::assertSame(['Lemon', '別の曲'], array_column($search->songs('lemo'), 'title'));
    }

    public function testSongsOfEnteredArtistComeFirst(): void
    {
        $search = $this->search($this->results(['さくら', '別のバンド'], ['さくら', 'テストバンド']));
        self::assertSame(['テストバンド', '別のバンド'], array_column($search->songs('さくら', 'てすとバンド'), 'artistName'));
    }

    public function testArtistsAreUnique(): void
    {
        $search = $this->search($this->results(['曲1', '別の人'], ['曲2', 'テストバンド'], ['曲3', 'テストバンド']));
        self::assertSame([['name' => 'テストバンド'], ['name' => '別の人']], $search->artists('テスト'));
    }

    public function testSameSearchIsSentOnlyOnce(): void
    {
        $search = $this->search($this->results(['さくら', 'テストバンド']));
        self::assertSame($search->songs('さくら'), $search->songs('さくら'));
        self::assertSame(1, $this->httpClient->getRequestsCount());
    }

    public function testFailureReturnsNothingAndIsNotRemembered(): void
    {
        $search = $this->search(
            new MockResponse('', ['http_code' => 403]),
            new MockResponse('not json'),
            new MockResponse('', ['error' => 'timeout']),
            $this->results(['さくら', 'テストバンド']),
        );
        self::assertSame([], $search->songs('さくら'));
        self::assertSame([], $search->songs('さくら'));
        self::assertSame([], $search->songs('さくら'));
        self::assertCount(1, $search->songs('さくら'));
    }

    public function testStopsBeforeTheLimit(): void
    {
        $search = $this->search($this->results(['a', 'b']), $this->results(['a', 'b']), $this->results(['a', 'b']), $this->results(['a', 'b']), $this->results(['a', 'b']));
        for ($i = 0; $i < 5; ++$i) {
            $search->songs("曲$i");
        }
        self::assertSame(4, $this->httpClient->getRequestsCount());
    }

    private function search(MockResponse ...$responses): ITunesSearch
    {
        $this->httpClient = new MockHttpClient($responses);
        $limiter = new RateLimiterFactory(['id' => 'test', 'policy' => 'fixed_window', 'limit' => 4, 'interval' => '1 hour'], new InMemoryStorage());

        return new ITunesSearch($this->httpClient, new ArrayAdapter(), $limiter, new NullLogger());
    }

    /** @param array{string, string} ...$songs */
    private function results(array ...$songs): MockResponse
    {
        return new MockResponse(json_encode([
            'results' => array_map(static fn (array $song): array => ['trackName' => $song[0], 'artistName' => $song[1]], $songs),
        ], \JSON_THROW_ON_ERROR));
    }
}
