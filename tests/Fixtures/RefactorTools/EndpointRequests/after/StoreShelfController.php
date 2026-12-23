<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EndpointRequests;

final class StoreShelfController
{
    public function __invoke(ShelfStoreRequest $request): string
    {
        return $request->string('label')->toString();
    }
}
