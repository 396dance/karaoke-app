<?php

namespace App\EventListener;

use App\Http\ApiErrorResponse;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/** API のエラーを JSON で返す。記録(ログ)は Symfony が先に残すので、細かい中身は返さない */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        [$code, $message] = match (true) {
            404 === $status => ['not_found', '見つかりませんでした'],
            $status < 500 => ['bad_request', '送られた内容が正しくありません'],
            default => ['server_error', 'エラーが発生しました。時間をおいてお試しください'],
        };

        $event->setResponse(new ApiErrorResponse($status, $code, $message));
    }
}
