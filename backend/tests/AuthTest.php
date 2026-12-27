<?php

namespace App\Tests;

use App\Entity\Member;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** ログイン、ログアウト、ログイン中の確認(A-01〜A-03) */
class AuthTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        // ログインの失敗回数を、テストごとに忘れるようにする
        static::getContainer()->get('cache.rate_limiter')->clear();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();
        self::assertStringEndsWith('_test', (string) $connection->getDatabase(), 'テスト用のデータベースではありません');
        foreach (['songs', 'artists', 'members'] as $table) {
            $connection->executeStatement("DELETE FROM $table");
        }

        $member = new Member('テスト太郎', 'taro@example.com');
        $member->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($member, 'correct-password'));
        $entityManager->persist($member);
        $entityManager->flush();
    }

    public function testLoginMeLogout(): void
    {
        $this->login('taro@example.com', 'correct-password');
        self::assertResponseStatusCodeSame(200);
        $data = $this->json();
        self::assertSame(['id', 'name', 'email'], array_keys($data));
        self::assertSame('テスト太郎', $data['name']);

        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(200);
        self::assertSame($data, $this->json());

        $this->post('/api/logout');
        self::assertResponseStatusCodeSame(204);

        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
        self::assertSame('unauthenticated', $this->json()['error']['code']);
    }

    public function testEmailIsCaseInsensitive(): void
    {
        $this->login(' Taro@Example.com', 'correct-password');
        self::assertResponseStatusCodeSame(200);
    }

    public function testWrongPasswordAndUnknownEmailLookTheSame(): void
    {
        $this->login('taro@example.com', 'wrong-password');
        self::assertResponseStatusCodeSame(401);
        $wrongPassword = $this->json();

        $this->login('nobody@example.com', 'wrong-password');
        self::assertResponseStatusCodeSame(401);
        self::assertSame($wrongPassword, $this->json());
    }

    public function testTooManyFailuresAreBlocked(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->login('taro@example.com', 'wrong-password');
            self::assertResponseStatusCodeSame(401);
        }

        // 止められている間は、正しいパスワードでもログインできない
        $this->login('taro@example.com', 'correct-password');
        self::assertResponseStatusCodeSame(429);
    }

    public function testRequestFromAnotherSiteIsRejected(): void
    {
        $this->login('taro@example.com', 'correct-password', 'https://evil.example');
        self::assertResponseStatusCodeSame(403);

        $this->login('taro@example.com', 'correct-password');
        $this->post('/api/logout', origin: 'https://evil.example');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(200);
    }

    /** パスを別の書き方(%61 は a)にしても、他のサイトからの操作は受け付けない */
    public function testCsrfCheckCannotBeBypassedByEncodedPath(): void
    {
        $this->login('taro@example.com', 'correct-password');
        foreach (['/%61pi/logout', '/api%2Flogout'] as $path) {
            $this->post($path, origin: 'https://evil.example');
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(200);
    }

    public function testBrokenRequestReturnsJsonError(): void
    {
        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => 'http://localhost'], content: '{');
        self::assertResponseStatusCodeSame(400);
        self::assertSame('bad_request', $this->json()['error']['code']);
    }

    public function testRegistrationIsNotPublic(): void
    {
        $this->post('/api/members', ['name' => 'a', 'email' => 'a@example.com', 'password' => 'password']);
        self::assertResponseStatusCodeSame(404);
    }

    private function login(string $email, string $password, string $origin = 'http://localhost'): void
    {
        $this->post('/api/login', ['email' => $email, 'password' => $password], $origin);
    }

    /** @param array<string, string> $data */
    private function post(string $path, array $data = [], string $origin = 'http://localhost'): void
    {
        $this->client->request('POST', $path, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $origin,
            // テスト用のブラウザは前のページの場所を自動で付けるので、送信元に合わせる
            'HTTP_REFERER' => $origin.'/',
        ], content: json_encode($data, \JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
