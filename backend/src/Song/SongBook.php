<?php

namespace App\Song;

use App\Entity\Artist;
use App\Entity\Member;
use App\Entity\Song;
use App\Http\InvalidInputException;
use App\Repository\ArtistRepository;
use App\Repository\SongRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * 持ち歌の登録、更新、削除。
 *
 * 同じ会員の変更が同時に来ても食い違わないよう、会員の行をロック(順番待ち)してから行う。
 * たとえば、曲が0件になったアーティストを消す直前に、別の画面で曲が足されるのを防ぐ。
 */
class SongBook
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ArtistRepository $artists,
        private SongRepository $songs,
    ) {
    }

    public function create(Member $member, SongInput $input): Song
    {
        return $this->change($member, function () use ($member, $input): Song {
            $artist = $this->findOrCreateArtist($member, $input->artistName);
            $this->rejectDuplicate($artist, $input->title);

            $song = new Song($artist, $input->title, $input->status, $input->memo);
            $this->entityManager->persist($song);

            return $song;
        });
    }

    /** @return Song|null 曲がない、または他の会員の曲なら null */
    public function update(Member $member, int $id, SongInput $input): ?Song
    {
        return $this->change($member, function () use ($member, $id, $input): ?Song {
            $song = $this->songs->findOneOfMember($member, $id);
            if (!$song) {
                return null;
            }

            $oldArtist = $song->getArtist();
            $artist = $this->findOrCreateArtist($member, $input->artistName);
            $this->rejectDuplicate($artist, $input->title, $song);

            $song->update($artist, $input->title, $input->status, $input->memo);
            $this->entityManager->flush();
            $this->removeArtistWithoutSongs($oldArtist);

            return $song;
        });
    }

    /** @return bool 曲がない、または他の会員の曲なら false */
    public function delete(Member $member, int $id): bool
    {
        return $this->change($member, function () use ($member, $id): bool {
            $song = $this->songs->findOneOfMember($member, $id);
            if (!$song) {
                return false;
            }

            $this->entityManager->remove($song);
            $this->entityManager->flush();
            $this->removeArtistWithoutSongs($song->getArtist());

            return true;
        });
    }

    /**
     * @template T
     *
     * @param callable(): T $change
     *
     * @return T
     */
    private function change(Member $member, callable $change): mixed
    {
        return $this->entityManager->wrapInTransaction(function () use ($member, $change): mixed {
            $this->entityManager->lock($member, LockMode::PESSIMISTIC_WRITE);

            return $change();
        });
    }

    private function findOrCreateArtist(Member $member, string $name): Artist
    {
        $artist = $this->artists->findOneBy(['member' => $member, 'name' => $name]);
        if (!$artist) {
            $artist = new Artist($member, $name);
            $this->entityManager->persist($artist);
            $this->entityManager->flush();
        }

        return $artist;
    }

    private function rejectDuplicate(Artist $artist, string $title, ?Song $except = null): void
    {
        $found = $this->songs->findOneBy(['artist' => $artist, 'title' => $title]);
        if ($found && $found !== $except) {
            throw new InvalidInputException(['title' => 'この曲はすでに登録されています']);
        }
    }

    private function removeArtistWithoutSongs(Artist $artist): void
    {
        if (0 === $this->songs->count(['artist' => $artist])) {
            $this->entityManager->remove($artist);
        }
    }
}
