<?php

namespace App\Security;

use App\Entity\Member;
use App\Http\ApiErrorResponse;
use App\Http\MemberResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/** ログインの成功、失敗、未ログインのときに JSON を返す */
class JsonAuthenticationHandler implements AuthenticationSuccessHandlerInterface, AuthenticationFailureHandlerInterface, AuthenticationEntryPointInterface
{
    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        $member = $token->getUser();
        \assert($member instanceof Member);

        return new MemberResponse($member);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return new ApiErrorResponse(Response::HTTP_TOO_MANY_REQUESTS, 'too_many_attempts', 'しばらく時間をおいてからお試しください');
        }

        // どちらが違うかは教えない(悪い人にヒントを与えないため)
        return new ApiErrorResponse(Response::HTTP_UNAUTHORIZED, 'invalid_credentials', 'メールアドレスまたはパスワードが違います');
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new ApiErrorResponse(Response::HTTP_UNAUTHORIZED, 'unauthenticated', 'もう一度ログインしてください');
    }
}
