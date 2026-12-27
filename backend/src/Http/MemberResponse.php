<?php

namespace App\Http;

use App\Entity\Member;
use Symfony\Component\HttpFoundation\JsonResponse;

/** 会員の情報を返すレスポンス。パスワードなどは入れない */
class MemberResponse extends JsonResponse
{
    public function __construct(Member $member)
    {
        parent::__construct([
            'id' => $member->getId(),
            'name' => $member->getName(),
            'email' => $member->getEmail(),
        ]);
    }
}
