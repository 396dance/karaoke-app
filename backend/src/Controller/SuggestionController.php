<?php

namespace App\Controller;

use App\Suggestion\ITunesSearch;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** 曲名とアーティスト名の入力候補(A-11、A-12) */
class SuggestionController
{
    public function __construct(private ITunesSearch $iTunesSearch)
    {
    }

    /** A-11: 曲の候補を取得する */
    #[Route('/api/suggestions/songs', methods: ['GET'])]
    public function songs(Request $request): Response
    {
        $title = $this->text($request, 'q');

        return new JsonResponse(['items' => '' === $title ? [] : $this->iTunesSearch->songs($title, $this->text($request, 'artistName'))]);
    }

    /** A-12: アーティストの候補を取得する */
    #[Route('/api/suggestions/artists', methods: ['GET'])]
    public function artists(Request $request): Response
    {
        $name = $this->text($request, 'q');

        return new JsonResponse(['items' => '' === $name ? [] : $this->iTunesSearch->artists($name)]);
    }

    private function text(Request $request, string $key): string
    {
        return mb_substr(mb_trim($request->query->getString($key)), 0, 100);
    }
}
