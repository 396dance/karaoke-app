<?php

namespace App\Repository;

use App\Entity\Member;
use App\Entity\Song;
use App\Entity\SongStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * 曲は会員の番号を持たない。曲を探すときは、必ず ofMember() から始めて持ち主で絞り込む。
 *
 * @extends ServiceEntityRepository<Song>
 */
class SongRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Song::class);
    }

    public function findOneOfMember(Member $member, int $id): ?Song
    {
        return $this->ofMember($member)
            ->andWhere('song.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<Song> アーティスト名順、同じアーティストの中は曲名順 */
    public function search(Member $member, ?SongStatus $status, string $text): array
    {
        $query = $this->ofMember($member)
            ->orderBy('artist.name')
            ->addOrderBy('song.title');

        if ($status) {
            $query->andWhere('song.status = :status')->setParameter('status', $status);
        }
        if ('' !== $text) {
            // % と _ は「どんな文字でも」という意味を持つので、ふつうの文字として扱う
            $query->andWhere('SEARCH_TEXT(song.title) LIKE :text OR SEARCH_TEXT(artist.name) LIKE :text')
                ->setParameter('text', '%'.addcslashes($text, '%_\\').'%');
        }

        return $query->getQuery()->getResult();
    }

    private function ofMember(Member $member): QueryBuilder
    {
        return $this->createQueryBuilder('song')
            ->innerJoin('song.artist', 'artist')
            ->addSelect('artist')
            ->andWhere('artist.member = :member')
            ->setParameter('member', $member);
    }
}
