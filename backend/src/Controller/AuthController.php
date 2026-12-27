<?php

namespace App\Controller;

use App\Entity\Member;
use App\Http\MemberResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class AuthController
{
    /** A-01: ログインする。実際の処理は security.yaml の json_login が行う */
    #[Route('/api/login', name: 'api_login', methods: ['POST'], format: 'json')]
    public function login(): never
    {
        throw new \LogicException('json_login の設定を確認してください');
    }

    /** A-02: ログアウトする */
    #[Route('/api/logout', methods: ['POST'])]
    public function logout(Request $request, TokenStorageInterface $tokenStorage): Response
    {
        $tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /** A-03: ログイン中の会員を取得する */
    #[Route('/api/me', methods: ['GET'])]
    public function me(#[CurrentUser] Member $member): Response
    {
        return new MemberResponse($member);
    }
}
