<?php

namespace App\EventSubscriber;

use App\Api\ApiException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onKernelException',
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        if ($exception instanceof UniqueConstraintViolationException) {
            $event->setResponse(new JsonResponse([
                'error' => [
                    'code' => 409,
                    'message' => 'Конфликт уникальных данных.',
                    'details' => [],
                ],
            ], 409));

            return;
        }

        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        $details = $exception instanceof ApiException ? $exception->getDetails() : [];

        $event->setResponse(new JsonResponse([
            'error' => [
                'code' => $status,
                'message' => $status >= 500 ? 'Внутренняя ошибка сервера.' : $exception->getMessage(),
                'details' => $details,
            ],
        ], $status));
    }
}
