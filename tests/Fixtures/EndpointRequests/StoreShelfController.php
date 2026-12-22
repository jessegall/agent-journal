<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequests;

use Illuminate\Container\Container;
use Illuminate\Http\JsonResponse;

/**
 * Takes the request of its own and asks for the base one as well.
 */
final readonly class StoreShelfController
{
    public function __construct(private Container $app) {}

    public function __invoke(ShelfStoreRequest $request): JsonResponse
    {
        return new JsonResponse(['isShared' => $this->app->make(ShelfRequest::class) === $request]);
    }
}
