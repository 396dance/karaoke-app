<?php

namespace App\EventListener;

use App\Http\ApiErrorResponse;
use App\Http\InvalidInputException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/** エラーを JSON で返す(Symfony は API だけを受け持つ)。記録(ログ)は Symfony が先に残すので、細かい中身は返さない */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if ($exception instanceof InvalidInputException) {
            $event->setResponse(new ApiErrorResponse($exception->getStatusCode(), 'validation_failed', '入力内容を確認してください', $exception->fields));

            return;
        }

        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        [$code, $message] = match (true) {
            404 === $status => ['not_found', '見つかりませんでした'],
            $status < 500 => ['bad_request', '送られた内容が正しくありません'],
            default => ['server_error', 'エラーが発生しました。時間をおいてお試しください'],
        };

        $event->setResponse(new ApiErrorResponse($status, $code, $message));
    }
}
