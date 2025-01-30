<?php

declare(strict_types=1);

namespace App\Service;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\Response;

final class ApiResponse
{
    public static function success(
        mixed $data = [],
        ?string $message = 'success',
        int $status = Response::HTTP_OK,
        ?array $meta = null,
    ): JsonResponse {
        if ($data instanceof ResourceCollection && $data->resource instanceof LengthAwarePaginator) {
            $response = $data->response()->getData(true);
            $paginator = $data->resource;
            $pagination = self::buildMinimalPagination($paginator);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $response['data'],
                'pagination' => $pagination,
                ...($meta !== null ? ['meta' => $meta] : []),
            ], $status);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            ...($meta !== null ? ['meta' => self::buildMeta($meta)] : []),
        ], $status);
    }

    public static function error(
        ?string $message = 'error',
        int $status = Response::HTTP_INTERNAL_SERVER_ERROR,
        ?array $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            ...($errors !== null ? ['errors' => $errors] : []),
            ...($meta !== null ? ['meta' => self::buildMeta($meta)] : []),
        ], $status);
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array<string, int|null>
     */
    private static function buildMinimalPagination(LengthAwarePaginator $paginator): array
    {
        return [
            'total' => $paginator->total(),
            'count' => $paginator->count(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
            'total_pages' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }

    private static function buildMeta(?array $customMeta = null): array
    {
        return array_merge([
            'timestamp' => now()->toIso8601String(),
            'api_version' => 'v1',
        ], $customMeta ?? []);
    }
}
