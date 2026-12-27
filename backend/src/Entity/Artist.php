<?php

namespace App\Entity;

use App\Repository\ArtistRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** アーティスト(会員ごとのデータ) */
#[ORM\Entity(repositoryClass: ArtistRepository::class)]
#[ORM\Table(name: 'artists')]
#[ORM\UniqueConstraint(name: 'uniq_artists_member_name', columns: ['member_id', 'name'])]
#[ORM\HasLifecycleCallbacks]
class Artist
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Member $member;

    #[ORM\Column(length: 100)]
    private string $name;

    public function __construct(Member $member, string $name)
    {
        $this->member = $member;
        $this->name = $name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMember(): Member
    {
        return $this->member;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
