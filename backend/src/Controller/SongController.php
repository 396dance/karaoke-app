<?php

namespace App\Controller;

use App\Entity\Member;
use App\Entity\Song;
use App\Entity\SongStatus;
use App\Http\InvalidInputException;
use App\Repository\SongRepository;
use App\Song\SongBook;
use App\Song\SongInput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** 持ち歌(A-05〜A-09)。どれもログイン中の会員の曲だけを扱う */
class SongController
{
    private const string ID = '[1-9]\d{0,17}';

    public function __construct(
        private SongRepository $songs,
        private SongBook $songBook,
    ) {
    }

    /** A-05: 一覧を取得する */
    #[Route('/api/songs', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] Member $member): Response
    {
        $statusText = $request->query->getString('status');
        $status = SongStatus::tryFrom($statusText);
        if ('' !== $statusText && !$status) {
            throw new InvalidInputException(['status' => '状態の値が正しくありません']);
        }

        $songs = $this->songs->search($member, $status, mb_trim($request->query->getString('q')));

        return new JsonResponse([
            'items' => array_map($this->toArray(...), $songs),
            'total' => \count($songs),
        ]);
    }

    /** A-06: 登録する */
    #[Route('/api/songs', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] Member $member): Response
    {
        $song = $this->songBook->create($member, SongInput::fromArray($request->toArray()));

        return new JsonResponse($this->toArray($song), Response::HTTP_CREATED);
    }

    /** A-07: 1件取得する */
    #[Route('/api/songs/{id<'.self::ID.'>}', methods: ['GET'])]
    public function show(int $id, #[CurrentUser] Member $member): Response
    {
        $song = $this->songs->findOneOfMember($member, $id) ?? throw new NotFoundHttpException();

        return new JsonResponse($this->toArray($song));
    }

    /** A-08: 更新する */
    #[Route('/api/songs/{id<'.self::ID.'>}', methods: ['PUT'])]
    public function update(int $id, Request $request, #[CurrentUser] Member $member): Response
    {
        $song = $this->songBook->update($member, $id, SongInput::fromArray($request->toArray()))
            ?? throw new NotFoundHttpException();

        return new JsonResponse($this->toArray($song));
    }

    /** A-09: 削除する */
    #[Route('/api/songs/{id<'.self::ID.'>}', methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] Member $member): Response
    {
        if (!$this->songBook->delete($member, $id)) {
            throw new NotFoundHttpException();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /** @return array<string, mixed> */
    private function toArray(Song $song): array
    {
        return [
            'id' => $song->getId(),
            'title' => $song->getTitle(),
            'artist' => ['id' => $song->getArtist()->getId(), 'name' => $song->getArtist()->getName()],
            'status' => $song->getStatus()->value,
            'memo' => $song->getMemo(),
            'createdAt' => $song->getCreatedAt()?->format(\DATE_ATOM),
            'updatedAt' => $song->getUpdatedAt()?->format(\DATE_ATOM),
        ];
    }
}
