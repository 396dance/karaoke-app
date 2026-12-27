<?php

namespace App\Tests;

use App\Entity\Member;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** API のテストの土台。テストごとに、テスト用のデータベースを空にする */
abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        // ログインの失敗回数を、テストごとに忘れるようにする
        static::getContainer()->get('cache.rate_limiter')->clear();

        $connection = static::getContainer()->get(Connection::class);
        self::assertStringEndsWith('_test', (string) $connection->getDatabase(), 'テスト用のデータベースではありません');
        foreach (['songs', 'artists', 'members'] as $table) {
            $connection->executeStatement("DELETE FROM $table");
        }
    }

    protected function createMember(string $name, string $email, string $password): Member
    {
        $member = new Member($name, $email);
        $member->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($member, $password));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($member);
        $entityManager->flush();

        return $member;
    }

    /** @param array<string, mixed>|null $data */
    protected function send(string $method, string $path, ?array $data = null, string $origin = 'http://localhost'): void
    {
        $this->client->request($method, $path, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $origin,
            // テスト用のブラウザは前のページの場所を自動で付けるので、送信元に合わせる
            'HTTP_REFERER' => $origin.'/',
        ], content: null === $data ? null : json_encode($data, \JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    protected function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
