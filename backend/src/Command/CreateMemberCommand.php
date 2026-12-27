<?php

namespace App\Command;

use App\Entity\Member;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:create-member', description: '会員を1人作る')]
class CreateMemberCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $member = new Member(
            (string) $io->ask('名前'),
            (string) $io->ask('メールアドレス'),
        );
        $password = (string) $io->askHidden('パスワード(8文字以上。画面には表示されません)');
        if ($password !== (string) $io->askHidden('パスワード(確認のため、もう一度)')) {
            $io->error('2回のパスワードが違います。もう一度やり直してください');

            return Command::FAILURE;
        }

        $violations = $this->validator->validate($member);
        $violations->addAll($this->validator->validate($password, [
            new Assert\Length(
                min: 8,
                max: 4096,
                minMessage: 'パスワードは8文字以上にしてください',
                maxMessage: 'パスワードが長すぎます',
            ),
        ]));
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error((string) $violation->getMessage());
            }

            return Command::FAILURE;
        }

        $member->setPassword($this->passwordHasher->hashPassword($member, $password));
        $this->entityManager->persist($member);
        $this->entityManager->flush();

        $io->success('会員を作りました');

        return Command::SUCCESS;
    }
}
