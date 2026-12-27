<?php

namespace App\Entity;

use App\Repository\MemberRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** 会員(ログインする人) */
#[ORM\Entity(repositoryClass: MemberRepository::class)]
#[ORM\Table(name: 'members')]
#[ORM\UniqueConstraint(name: 'uniq_members_email', columns: ['email'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity('email', message: 'このメールアドレスはすでに登録されています')]
class Member implements UserInterface, PasswordAuthenticatedUserInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: '名前を入力してください')]
    #[Assert\Length(max: 50, maxMessage: '名前は50文字までです')]
    private string $name;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'メールアドレスを入力してください')]
    #[Assert\Email(message: 'メールアドレスの形が正しくありません')]
    #[Assert\Length(max: 180, maxMessage: 'メールアドレスは180文字までです')]
    private string $email;

    /** ハッシュ化したパスワード */
    #[ORM\Column]
    private string $password = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = ['ROLE_USER'];

    public function __construct(string $name, string $email)
    {
        $this->name = trim($name);
        $this->email = self::normalizeEmail($email);
    }

    /** 大文字と小文字の違いでログインできなくならないよう、小文字にそろえる */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    /** Symfony が古い仕組みとの互換のために求めるもの。何もしない */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
