<?php

namespace App\Controller\Api;

use App\Api\ApiException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

abstract class BaseApiController extends AbstractController
{
    protected function success(array $data, array $meta = [], int $status = 200): JsonResponse
    {
        $payload = ['data' => $data];
        if ([] !== $meta) {
            $payload['meta'] = $meta;
        }

        return $this->json($payload, $status);
    }

    protected function item(array $data, int $status = 200): JsonResponse
    {
        return $this->json(['data' => $data], $status);
    }

    protected function empty(int $status = 204): JsonResponse
    {
        return new JsonResponse(null, $status);
    }

    protected function requestData(Request $request): array
    {
        try {
            return [] === trim($request->getContent()) ? [] : $request->toArray();
        } catch (\JsonException $exception) {
            throw new ApiException(400, 'Некорректный JSON в теле запроса.', previous: $exception);
        }
    }
}
