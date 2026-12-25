<?php

namespace App\Shared\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\AbstractPaginator;

final class PaginatedApiData
{
    /**
     * @return array{items: mixed, links: array<string, mixed>, meta: array<string, mixed>}
     */
    public static function from(AnonymousResourceCollection $collection, Request $request): array
    {
        $paginator = $collection->resource;

        if (! $paginator instanceof AbstractPaginator) {
            return [
                'items' => $collection->resolve($request),
                'links' => [],
                'meta' => [],
            ];
        }

        $paginated = $paginator->toArray();

        return [
            'items' => $collection->resolve($request),
            'links' => [
                'first' => $paginated['first_page_url'] ?? null,
                'last' => $paginated['last_page_url'] ?? null,
                'prev' => $paginated['prev_page_url'] ?? null,
                'next' => $paginated['next_page_url'] ?? null,
            ],
            'meta' => [
                'current_page' => $paginated['current_page'] ?? null,
                'from' => $paginated['from'] ?? null,
                'last_page' => $paginated['last_page'] ?? null,
                'path' => $paginated['path'] ?? null,
                'per_page' => $paginated['per_page'] ?? null,
                'to' => $paginated['to'] ?? null,
                'total' => $paginated['total'] ?? null,
            ],
        ];
    }
}
