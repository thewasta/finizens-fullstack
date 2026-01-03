<?php
declare(strict_types=1);

namespace App\Shared\Entrypoint\Http;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

abstract class BaseController extends AbstractController
{
    protected function responseEmpty(int $status = 200): JsonResponse
    {
        return new JsonResponse(null, $status);
    }

    protected function responseCreated(mixed $data): JsonResponse
    {
        return new JsonResponse($data, JsonResponse::HTTP_CREATED);
    }

    protected function responseBadRequest(string $message = '', bool $empty = false): JsonResponse
    {
        if ($empty) {
            return new JsonResponse(null, JsonResponse::HTTP_BAD_REQUEST);
        }
        return new JsonResponse(['error' => $message], JsonResponse::HTTP_BAD_REQUEST);
    }

    protected function responseNotFound(string $message = ''): JsonResponse
    {
        return new JsonResponse(['error' => $message], JsonResponse::HTTP_NOT_FOUND);
    }

    protected function responseMethodNotAllowed(): JsonResponse
    {
        return new JsonResponse(null, JsonResponse::HTTP_METHOD_NOT_ALLOWED);
    }

    protected function responseServerError(string $message = ''): JsonResponse
    {
        return new JsonResponse(['error' => $message], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
    }

    protected function getJsonRequestBody(Request $request): array
    {
        $content = $request->getContent();
        if (empty($content)) {
            return [];
        }

        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        return is_array($data) ? $data : [];
    }
}
