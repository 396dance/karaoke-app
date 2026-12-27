<?php

namespace App\Entity;

use App\Repository\SongRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** 曲(持ち歌)。持ち主の会員は、アーティストからたどる */
#[ORM\Entity(repositoryClass: SongRepository::class)]
#[ORM\Table(name: 'songs')]
#[ORM\UniqueConstraint(name: 'uniq_songs_artist_title', columns: ['artist_id', 'title'])]
#[ORM\HasLifecycleCallbacks]
class Song
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Artist $artist;

    #[ORM\Column(length: 100)]
    private string $title;

    #[ORM\Column(length: 20)]
    private SongStatus $status;

    #[ORM\Column(type: Types::TEXT, length: 65535, nullable: true)]
    private ?string $memo;

    public function __construct(Artist $artist, string $title, SongStatus $status, ?string $memo = null)
    {
        $this->update($artist, $title, $status, $memo);
    }

    public function update(Artist $artist, string $title, SongStatus $status, ?string $memo): void
    {
        $this->artist = $artist;
        $this->title = $title;
        $this->status = $status;
        $this->memo = $memo;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArtist(): Artist
    {
        return $this->artist;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getStatus(): SongStatus
    {
        return $this->status;
    }

    public function getMemo(): ?string
    {
        return $this->memo;
    }
}
