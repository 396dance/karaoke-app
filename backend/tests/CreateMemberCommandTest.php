<?php

namespace App\Tests;

use App\Repository\MemberRepository;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** 最初のアカウントを作るコマンド */
class CreateMemberCommandTest extends KernelTestCase
{
    protected function setUp(): void
    {
        $connection = static::getContainer()->get(Connection::class);
        self::assertStringEndsWith('_test', (string) $connection->getDatabase(), 'テスト用のデータベースではありません');
        foreach (['songs', 'artists', 'members'] as $table) {
            $connection->executeStatement("DELETE FROM $table");
        }
    }

    public function testCreatesMemberWithHashedPassword(): void
    {
        $tester = $this->runCommand(['テスト太郎', 'Taro@example.com', 'my-password', 'my-password']);
        $tester->assertCommandIsSuccessful();
        self::assertStringNotContainsString('my-password', $tester->getDisplay());

        $member = static::getContainer()->get(MemberRepository::class)->loadUserByIdentifier('taro@example.com');
        self::assertNotNull($member);
        self::assertNotSame('my-password', $member->getPassword());
        self::assertTrue(password_verify('my-password', $member->getPassword()));
    }

    public function testRejectsInvalidInput(): void
    {
        self::assertSame(1, $this->runCommand(['', 'not-an-email', 'short', 'short'])->getStatusCode());
        self::assertSame(1, $this->runCommand(['太郎', 'taro@example.com', 'my-password', 'different'])->getStatusCode());
        self::assertSame(0, static::getContainer()->get(MemberRepository::class)->count());
    }

    public function testRejectsDuplicateEmail(): void
    {
        $this->runCommand(['太郎', 'taro@example.com', 'my-password', 'my-password'])->assertCommandIsSuccessful();
        $tester = $this->runCommand(['次郎', 'TARO@example.com', 'my-password', 'my-password']);
        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString('すでに登録されています', $tester->getDisplay());
    }

    /** @param list<string> $inputs */
    private function runCommand(array $inputs): CommandTester
    {
        $tester = new CommandTester((new Application(static::$kernel ?? static::bootKernel()))->find('app:create-member'));
        $tester->setInputs($inputs);
        $tester->execute([]);

        return $tester;
    }
}
