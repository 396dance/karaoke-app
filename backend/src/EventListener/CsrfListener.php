<?php

namespace App\EventListener;

use App\Http\ApiErrorResponse;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * データを変える API は、このアプリの画面から送られたものだけを受け付ける。
 * ログインの処理(優先度 8)より先に動かす。
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 10)]
class CsrfListener
{
    public function __construct(private CsrfTokenManagerInterface $csrfTokenManager)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->isMethodSafe() || !str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        // 「csrf-token」は、合言葉ではなく送信元のサイトで確かめるときの決まった値
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken('api', 'csrf-token'))) {
            $event->setResponse(new ApiErrorResponse(Response::HTTP_FORBIDDEN, 'invalid_origin', 'この操作はできません。画面を読み込み直してお試しください'));
        }
    }
}
