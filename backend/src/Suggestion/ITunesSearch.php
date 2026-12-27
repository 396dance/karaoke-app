<?php

namespace App\Suggestion;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * iTunes の検索で、実在する曲名とアーティスト名の候補を探す。
 * 候補が出なくても手で入力できるので、失敗したときはエラーにせず、空の一覧を返す。
 */
class ITunesSearch
{
    private const int MAX_ITEMS = 8;
    private const int CACHE_SECONDS = 86400;

    /** 歌う曲の候補にならないもの(カラオケ音源、オルゴールなど) */
    private const string UNWANTED = '/カラオケ|karaoke|オルゴール|music box|instrumental|インストゥルメンタル|off vocal|piano cover|ピアノカバー|BGM/iu';

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        #[Target('itunes_search')]
        private RateLimiterFactoryInterface $limiterFactory,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param string $artistName 入力済みのアーティスト名。あれば、そのアーティストの曲を先に出す
     *
     * @return list<array{title: string, artistName: string}>
     */
    public function songs(string $title, string $artistName = ''): array
    {
        $songs = '' === $artistName
            ? $this->search($title, 'songTerm')
            : $this->search("$title $artistName");

        // 英数字の検索では関係のない曲が混じりやすいので、曲名に含まれるものを先にする。
        // 日本語では「レモ」で「Lemon」も見つかるので、曲名との違いでは順番を変えない
        $titleMatters = 1 === preg_match('/^[\x20-\x7e]+$/', $title);
        $score = static fn (array $song): int => ('' !== $artistName && self::contains($song['artistName'], $artistName) ? 2 : 0)
            + ($titleMatters && self::contains($song['title'], $title) ? 1 : 0);
        // 点数が同じものは、iTunes が返した順(人気などの順)のままになる
        usort($songs, static fn (array $a, array $b): int => $score($b) <=> $score($a));

        return \array_slice($songs, 0, self::MAX_ITEMS);
    }

    /** @return list<array{name: string}> */
    public function artists(string $name): array
    {
        $names = array_values(array_unique(array_column($this->search($name, 'artistTerm'), 'artistName')));
        usort($names, static fn (string $a, string $b): int => self::contains($b, $name) <=> self::contains($a, $name));

        return array_map(static fn (string $name): array => ['name' => $name], \array_slice($names, 0, self::MAX_ITEMS));
    }

    /** @return list<array{title: string, artistName: string}> */
    private function search(string $term, ?string $attribute = null): array
    {
        $query = array_filter([
            'term' => $term,
            'attribute' => $attribute,
            'entity' => 'song',
            'media' => 'music',
            'country' => 'JP',
            'lang' => 'ja_jp',
            'limit' => 50,
        ], static fn (mixed $value): bool => null !== $value);

        try {
            // 同じ文字の検索は、1日の間は前の結果を使う。失敗したときは覚えない
            return $this->cache->get('itunes_'.hash('xxh128', serialize($query)), function (ItemInterface $item) use ($query): array {
                $item->expiresAfter(self::CACHE_SECONDS);
                if (!$this->limiterFactory->create()->consume()->isAccepted()) {
                    throw new SearchUnavailableException('検索の回数が上限に近いため、控えました');
                }

                $response = $this->httpClient->request('GET', 'https://itunes.apple.com/search', [
                    'query' => $query,
                    'timeout' => 3,
                    'max_duration' => 4,
                ]);

                return self::toSongs($response->getContent());
            });
        } catch (ExceptionInterface|SearchUnavailableException|\JsonException $e) {
            $this->logger->warning('iTunes の検索ができませんでした: {reason}', ['reason' => $e::class]);

            return [];
        }
    }

    /** @return list<array{title: string, artistName: string}> */
    private static function toSongs(string $json): array
    {
        $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        $songs = [];
        foreach (\is_array($data['results'] ?? null) ? $data['results'] : [] as $result) {
            $title = $result['trackName'] ?? null;
            $artistName = $result['artistName'] ?? null;
            if (!\is_string($title) || !\is_string($artistName)
                || mb_strlen($title) > 100 || mb_strlen($artistName) > 100
                || preg_match(self::UNWANTED, "$title\n$artistName")
            ) {
                continue;
            }
            $songs["$title\n$artistName"] = ['title' => $title, 'artistName' => $artistName];
        }

        return array_values($songs);
    }

    /** 大文字と小文字、ひらがなとカタカナ、全角と半角の違いを気にせずに、含まれるか調べる */
    private static function contains(string $text, string $part): bool
    {
        $normalize = static fn (string $value): string => mb_strtolower(mb_convert_kana($value, 'asKCV'));

        return str_contains($normalize($text), $normalize($part));
    }
}
