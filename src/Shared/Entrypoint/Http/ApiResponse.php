<?php
declare(strict_types=1);

namespace App\Shared\Entrypoint\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

final class ApiResponse
{
    public static function empty(int $status = 200): JsonResponse
    {
        return new JsonResponse(null, $status);
    }

    public static function created(mixed $data): JsonResponse
    {
        return new JsonResponse($data, JsonResponse::HTTP_CREATED);
    }

    public static function badRequest(string $message = ''): JsonResponse
    {
        return new JsonResponse(['error' => $message], JsonResponse::HTTP_BAD_REQUEST);
    }

    public static function notFound(string $message = ''): JsonResponse
    {
        return new JsonResponse(['error' => $message], JsonResponse::HTTP_NOT_FOUND);
    }

    public static function methodNotAllowed(): JsonResponse
    {
        return new JsonResponse(null, JsonResponse::HTTP_METHOD_NOT_ALLOWED);
    }

    public static function serverError(string $message = ''): JsonResponse
    {
        return new JsonResponse(['error' => $message], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
    }

    private function __construct()
    {
    }
}
