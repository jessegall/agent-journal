<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EndpointRequests;

use Illuminate\Http\Request;

final class StoreShelfController
{
    public function __invoke(Request $request): string
    {
        return $request->string('label')->toString();
    }
}
